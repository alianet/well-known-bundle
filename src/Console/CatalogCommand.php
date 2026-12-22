<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Console;

use Alianet\WellKnown\Capability\RegistryCoverage;
use Alianet\WellKnown\Capability\ResourceCapability;
use Alianet\WellKnown\Capability\ResourceCatalog;
use Alianet\WellKnown\Registry\Registry;
use Alianet\WellKnownBundle\Configuration\AuthoringOptions;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class CatalogCommand extends Command
{
    public const array DESCRIPTIONS = [
        'well-known:list' => 'List Core resources, publication modes and IANA coverage.',
        'well-known:describe' => 'Describe a resource ID or registry suffix.',
    ];

    public function __construct(string $name)
    {
        parent::__construct($name);
        $this->setDescription(self::DESCRIPTIONS[$name]);
        if ($name !== 'well-known:describe') {
            return;
        }

        $this->addArgument('id', InputArgument::REQUIRED, 'Exact resource ID or registry suffix.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($this->getName() === 'well-known:list') {
            if (class_exists(RegistryCoverage::class)) {
                /** @var RegistryCoverage&object{total: int, handled: int, missing: list<string>} $coverage */
                $coverage = RegistryCoverage::forRegistry(Registry::default());
                $output->writeln([
                    \sprintf('IANA coverage: %d of %d', $coverage->handled, $coverage->total),
                    'Missing: ' . implode(', ', $coverage->missing),
                ], OutputInterface::OUTPUT_RAW);
            } else {
                $output->writeln('IANA coverage unavailable with this Core version.');
            }

            foreach (ResourceCatalog::all() as $resource) {
                $output->writeln(self::summary($resource), OutputInterface::OUTPUT_RAW);
            }

            return self::SUCCESS;
        }

        $id = $input->getArgument('id');
        if (!\is_string($id)) {
            return self::INVALID;
        }

        return self::describeResource($id, $output);
    }

    private static function describeResource(string $id, OutputInterface $output): int
    {
        $resource = ResourceCatalog::get($id);
        $entry = Registry::default()->get($resource->registrationSuffix ?? $id);
        if ($resource === null && $entry === null) {
            $output->writeln('Unknown resource ID or registry suffix.');

            return self::FAILURE;
        }
        if ($resource !== null) {
            $output->writeln([
                self::summary($resource),
                $resource->classification . ' ' . $resource->implementationLevel,
                $resource->specificationVersion,
                $resource->specificationReference,
            ], OutputInterface::OUTPUT_RAW);
        }
        $notice = AuthoringOptions::externalNotice($id);
        if ($notice !== null) {
            $output->writeln($notice);
        }
        if ($entry !== null) {
            $output->writeln('Registry: ' . $entry->suffix . ' ' . ($entry->status->value ?? 'vendor')
                . ' ' . $entry->reference, OutputInterface::OUTPUT_RAW);
        }
        if ($resource !== null) {
            return self::SUCCESS;
        }

        self::describePaths($id, $output);

        return self::SUCCESS;
    }

    private static function describePaths(string $id, OutputInterface $output): void
    {
        $paths = array_filter(
            ResourceCatalog::all(),
            static fn(ResourceCapability $path): bool => $path->registrationSuffix === $id,
        );
        if ($paths === []) {
            $output->writeln('No managed publication for this suffix. Use external ownership.');
        }
        foreach ($paths as $path) {
            $output->writeln(self::summary($path), OutputInterface::OUTPUT_RAW);
        }
    }

    private static function summary(ResourceCapability $resource): string
    {
        $modes = array_column($resource->publicationModes(), 'value');
        $modes[] = 'external';

        return $resource->id . ' ' . $resource->basePath . ' ' . implode(', ', $modes);
    }
}
