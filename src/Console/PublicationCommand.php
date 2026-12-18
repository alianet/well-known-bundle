<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Console;

use Alianet\WellKnown\Document\InvalidDocument;
use Alianet\WellKnown\Publication\AssessmentStatus;
use Alianet\WellKnown\Publication\UnsupportedPublication;
use Alianet\WellKnown\StaticPublishing\ChangeKind;
use Alianet\WellKnown\StaticPublishing\FilesystemGenerator;
use Alianet\WellKnown\StaticPublishing\PublicationFailed;
use Alianet\WellKnown\StaticPublishing\PublicationPlan;
use Alianet\WellKnownBundle\Configuration\ConfiguredPublications;
use DateTimeImmutable;
use InvalidArgumentException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingException;

final class PublicationCommand extends Command
{
    public const array DESCRIPTIONS = [
        'well-known:generate' => 'Generate configured static well-known documents.',
        'well-known:validate' => 'Validate enabled well-known publications.',
        'well-known:status' => 'List configured well-known endpoints and their modes.',
        'well-known:doctor' => 'Check publication configuration and local static targets.',
    ];

    public function __construct(
        private readonly string $operation,
        private readonly ConfiguredPublications $publications,
    ) {
        parent::__construct($operation);
        $this->setDescription(self::DESCRIPTIONS[$operation]);
        if ($operation === 'well-known:validate' || $operation === 'well-known:doctor') {
            $this->addOption('strict', null, InputOption::VALUE_NONE, 'Fail on validation warnings.');
        }
        if ($operation !== 'well-known:generate') {
            return;
        }

        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Preview changes without writing files.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            if ($this->operation === 'well-known:status') {
                $this->showStatus($output);

                return self::SUCCESS;
            }

            return $this->checkPublications($input, $output);
        } catch (InvalidDocument|UnsupportedPublication $error) {
            $issue = $error->issue;
            $output->writeln(
                \sprintf('%s [%s] %s', $issue->path, $issue->code, $issue->message),
                OutputInterface::OUTPUT_RAW,
            );

            return self::FAILURE;
        } catch (InvalidArgumentException|PublicationFailed|RoutingException $error) {
            $output->writeln($error->getMessage(), OutputInterface::OUTPUT_RAW);

            return self::FAILURE;
        }
    }

    private function checkPublications(InputInterface $input, OutputInterface $output): int
    {
        $generate = $this->operation === 'well-known:generate';
        $validate = $this->operation === 'well-known:validate';
        $now = new DateTimeImmutable();
        if (!$generate) {
            if (!$this->assess($input, $output, $now)) {
                return self::FAILURE;
            }
            if ($validate) {
                $output->writeln('Publication configuration is valid.');

                return self::SUCCESS;
            }
        }

        $plans = [];
        $roots = [];
        foreach ($this->publications->staticPublications() as $origin => $publication) {
            $plan = PublicationPlan::fromConfiguration(
                $publication['documents'],
                $origin,
                $now,
                profile: $this->publications->validationProfile(),
            );
            if ($plan->files === []) {
                continue;
            }

            $plans[$origin] = $plan;
            $roots[$origin] = $publication['output_directory'];
        }

        $this->checkTargets($plans, $roots, $generate && $input->getOption('dry-run') !== true, $output);

        return self::SUCCESS;
    }

    private function assess(InputInterface $input, OutputInterface $output, DateTimeImmutable $now): bool
    {
        $accepted = $strict = true;
        foreach ($this->publications->assessments($now) as [$origin, $assessment]) {
            foreach ($assessment->issues as $issue) {
                $output->writeln(\sprintf(
                    '%s %s %s %s %s %s [%s]',
                    $issue->severity->value,
                    $origin,
                    $assessment->id,
                    $issue->path,
                    $issue->code,
                    $issue->message,
                    $issue->reference,
                ), OutputInterface::OUTPUT_RAW);
            }

            $accepted = $accepted && $assessment->publication === AssessmentStatus::Accepted;
            $strict = $strict && $assessment->strictLocalChecks === AssessmentStatus::Accepted;
        }

        $output->writeln('Environment acceptance (' . $this->publications->validationProfile()->value . '): '
            . ($accepted ? 'accepted' : 'rejected'));
        $output->writeln('Strict local checks: ' . ($strict ? 'accepted' : 'failed'));
        $output->writeln('Production readiness: unverified');

        return $accepted && (!(bool) $input->getOption('strict') || $strict);
    }

    private function showStatus(OutputInterface $output): void
    {
        $configured = false;
        foreach ($this->publications->endpointSettings() as $endpoint) {
            $configured = true;
            $output->writeln(\sprintf(
                '%s %s %s %s',
                $endpoint['origin'],
                $endpoint['id'],
                $endpoint['mode'],
                $endpoint['enabled'] ? 'enabled' : 'disabled',
            ), OutputInterface::OUTPUT_RAW);
        }

        if ($configured) {
            return;
        }

        $output->writeln('No well-known endpoints configured.');
    }

    /**
     * @param array<string, PublicationPlan> $plans
     * @param array<string, ?string> $roots
     */
    private function checkTargets(array $plans, array $roots, bool $write, OutputInterface $output): void
    {
        if ($plans === []) {
            $output->writeln('No enabled static publications.');

            return;
        }

        $states = $this->publications->stateDirectories();
        $generators = [];
        foreach ($plans as $origin => $plan) {
            $root = $roots[$origin] ?? throw new InvalidArgumentException($origin . ' requires output_directory.');
            $state = $states[$origin] ?? throw new InvalidArgumentException($origin . ' requires state_directory.');
            $generator = new FilesystemGenerator($root, $state);
            $this->assertIsolatedTarget($origin, $root, $state, $roots, $states);
            $generators[$origin] = $generator;

            self::preflight($generator, $plan, $origin, $write, $output);
        }

        if (!$write) {
            return;
        }

        foreach ($generators as $origin => $generator) {
            foreach ($generator->generate($plans[$origin]) as $change) {
                $output->writeln(
                    \sprintf('%s %s %s', $origin, $change->kind->value, $change->path),
                    OutputInterface::OUTPUT_RAW,
                );
            }
        }
    }

    private static function preflight(
        FilesystemGenerator $generator,
        PublicationPlan $plan,
        string $origin,
        bool $write,
        OutputInterface $output,
    ): void {
        foreach ($generator->dryRun($plan) as $change) {
            if ($change->desiredHash === null) {
                continue;
            }

            if (!$write || $change->kind === ChangeKind::Conflict) {
                $output->writeln(
                    \sprintf('%s %s %s', $origin, $change->kind->value, $change->path),
                    OutputInterface::OUTPUT_RAW,
                );
            }

            if ($change->kind === ChangeKind::Conflict) {
                throw new PublicationFailed('Resolve publication conflicts before writing.');
            }
        }
    }

    /**
     * @param array<string, ?string> $roots
     * @param array<string, string> $states
     */
    private function assertIsolatedTarget(
        string $origin,
        string $root,
        string $state,
        array $roots,
        array $states,
    ): void {
        foreach ($roots as $otherOrigin => $otherRoot) {
            if ($origin === $otherOrigin || $otherRoot === null) {
                continue;
            }

            if (
                $root === $otherRoot
                || str_starts_with($root, $otherRoot . '/')
                || str_starts_with($otherRoot, $root . '/')
                || str_starts_with($state, $otherRoot . '/')
                || $state === $otherRoot
                || $state === ($states[$otherOrigin] ?? null)
            ) {
                throw new InvalidArgumentException(
                    'Use separate public and state directories for each origin.',
                );
            }
        }
    }
}
