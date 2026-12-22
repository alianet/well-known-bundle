<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests;

use Alianet\WellKnown\Capability\RegistryCoverage;
use Alianet\WellKnown\Registry\Registry;
use Alianet\WellKnownBundle\Configuration\ConfiguredPublications;
use Alianet\WellKnownBundle\Console\PublicationCommand;
use Alianet\WellKnownBundle\Tests\Fixtures\TestKernel;
use LogicException;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Routing\RouterInterface;

final class ConsoleTest extends TestCase
{
    private const array STATIC_ENDPOINT = [
        'gpc.json' => ['enabled' => true, 'fields' => ['gpc' => true, 'lastUpdate' => '2025-01-01']],
    ];

    public function testWithdrawnRegistrationInAllModes(): void
    {
        $this->checkWithdrawal('http-opportunistic', 'http://example.com', ['origins' => ['http://example.com']]);
        $this->checkWithdrawal('privacy-sandbox-attestations.json', 'https://example.com', [
            'mediaType' => 'application/json',
            'content' => (string) file_get_contents(__DIR__ . '/Fixtures/attestations.json'),
        ]);
        $this->checkWithdrawal('tpcd/grace-period.json', 'https://example.com', [
            'mediaType' => 'application/json',
            'content' => '{"ThirdPartyOptOutPercentage":50}',
        ]);
        $this->checkWithdrawal('related-website-set.json', 'https://example.com', [
            'mediaType' => 'application/json',
            'role' => 'primary',
            'content' => '{"primary":"https://example.com"}',
        ]);
        $this->checkWithdrawal('mud', 'https://example.com', ['mediaType' => 'application/mud+json', 'content' => '{}']);
    }

    public function testCatalogCommandsAndUnknownIdWarnings(): void
    {
        $this->withApplication([
            'endpoints' => [
                'change-password' => ['enabled' => false],
                'webfinger' => ['enabled' => false],
                'matrix' => ['enabled' => true, 'mode' => 'external'],
                'ashrae' => ['enabled' => true, 'mode' => 'external'],
                'coap' => ['enabled' => true, 'mode' => 'external'],
                'coap-eap' => ['enabled' => true, 'mode' => 'external'],
                'dots' => ['enabled' => true, 'mode' => 'external'],
                'masque' => ['enabled' => true, 'mode' => 'external'],
                'mercure' => ['enabled' => true, 'mode' => 'external'],
                'edhoc' => ['enabled' => true, 'mode' => 'external'],
                'rd' => ['enabled' => true, 'mode' => 'external'],
                'thread' => ['enabled' => true, 'mode' => 'external'],
                'custom' => ['enabled' => true, 'mode' => 'external'],
                'typo' => ['enabled' => false],
            ],
            'hosts' => ['second.example' => ['endpoints' => [
                'caldav' => ['enabled' => false],
                'unused' => ['mode' => 'dynamic'],
            ]]],
        ], static function (TestKernel $kernel): void {
            $app = new Application($kernel);
            $list = new CommandTester($app->find('well-known:list'));
            self::assertSame(Command::SUCCESS, $list->execute([]));
            self::assertStringContainsString('matrix/client /.well-known/matrix/client static, dynamic, external', $list->getDisplay());
            $describe = new CommandTester($app->find('well-known:describe'));
            self::assertSame(Command::SUCCESS, $describe->execute(['id' => 'matrix/server']));
            self::assertStringContainsString('Registry: matrix ', $describe->getDisplay());
            self::assertSame(Command::SUCCESS, $describe->execute(['id' => 'matrix']));
            if (class_exists(RegistryCoverage::class)) {
                /** @var RegistryCoverage&object{total: int, handled: int, missing: list<string>} $coverage */
                $coverage = RegistryCoverage::forRegistry(Registry::default());
                self::assertStringContainsString('IANA coverage: ' . $coverage->handled . ' of ' . $coverage->total, $list->getDisplay());
                self::assertStringContainsString('Missing: ' . implode(', ', $coverage->missing), $list->getDisplay());
            } else {
                self::assertStringContainsString('IANA coverage unavailable', $list->getDisplay());
            }

            self::assertStringContainsString('matrix/client', $describe->getDisplay());
            self::assertStringContainsString('matrix/server', $describe->getDisplay());
            self::assertStringNotContainsString('No managed publication', $describe->getDisplay());
            self::assertSame(Command::SUCCESS, $describe->execute(['id' => 'ashrae']));
            self::assertStringContainsString('format is not validated', $describe->getDisplay());
            self::assertSame(Command::SUCCESS, $describe->execute(['id' => 'coap']));
            self::assertStringContainsString('WebSocket', $describe->getDisplay());
            self::assertSame(Command::SUCCESS, $describe->execute(['id' => 'coap-eap']));
            self::assertStringContainsString('external CoAP authenticator', $describe->getDisplay());
            self::assertSame(Command::SUCCESS, $describe->execute(['id' => 'masque']));
            self::assertStringContainsString('connect-udp', $describe->getDisplay());
            self::assertStringContainsString('connect-ip', $describe->getDisplay());
            self::assertSame(Command::SUCCESS, $describe->execute(['id' => 'mercure']));
            self::assertStringContainsString('text/event-stream', $describe->getDisplay());
            self::assertSame(Command::SUCCESS, $describe->execute(['id' => 'dots']));
            self::assertStringContainsString('external CoAP signal channel', $describe->getDisplay());
            self::assertSame(Command::SUCCESS, $describe->execute(['id' => 'edhoc']));
            self::assertStringContainsString('external CoAP service', $describe->getDisplay());
            self::assertSame(Command::SUCCESS, $describe->execute(['id' => 'rd']));
            self::assertStringContainsString('CoRE Resource Directory', $describe->getDisplay());
            self::assertSame(Command::SUCCESS, $describe->execute(['id' => 'thread']));
            self::assertStringContainsString('format is not validated', $describe->getDisplay());
            self::assertSame(Command::FAILURE, $describe->execute(['id' => 'typo']));

            $generate = new CommandTester($app->find('well-known:generate'));
            self::assertSame(Command::SUCCESS, $generate->execute([]));
            foreach (['status', 'validate', 'doctor'] as $name) {
                $tester = new CommandTester($app->find('well-known:' . $name));
                self::assertSame(Command::SUCCESS, $tester->execute([]));
                if ($name === 'validate') {
                    self::assertStringContainsString('format is not validated', $tester->getDisplay());
                    self::assertStringContainsString('WebSocket', $tester->getDisplay());
                    self::assertStringContainsString('external CoAP authenticator', $tester->getDisplay());
                }
                $display = $tester->getDisplay();
                self::assertSame(3, substr_count($display, 'unknown_resource_id'));
                self::assertStringContainsString('warning https://example.com custom unknown_resource_id', $display);
                self::assertStringContainsString('warning https://example.com typo unknown_resource_id', $display);
                self::assertStringContainsString('warning https://second.example unused unknown_resource_id', $display);
                if ($name === 'status') {
                    self::assertStringContainsString('change-password redirect disabled', $display);
                    self::assertStringContainsString('webfinger dynamic disabled', $display);
                    self::assertStringContainsString('caldav redirect disabled', $display);
                } else {
                    self::assertSame(Command::FAILURE, $tester->execute(['--strict' => true]));
                }
            }
        });
    }

    public function testCheckAndCleanAfterDisablingLastDocument(): void
    {
        $this->withApplication([
            'output_directory' => '%kernel.project_dir%/public',
            'state_directory' => '%kernel.project_dir%/state',
            'endpoints' => self::STATIC_ENDPOINT,
        ], static function (TestKernel $kernel, string $directory): void {
            $app = new Application($kernel);
            $generate = new CommandTester($app->find('well-known:generate'));
            $path = $directory . '/public/.well-known/gpc.json';
            $check = ['--check' => true];
            self::assertSame(Command::FAILURE, $generate->execute($check));
            self::assertFileDoesNotExist($path);
            self::assertFileDoesNotExist($directory . '/state/publication.lock');
            self::assertSame(Command::SUCCESS, $generate->execute([]));
            self::assertSame(Command::SUCCESS, $generate->execute($check));
            $body = (string) file_get_contents($path);
            $empty = new ConfiguredPublications([
                'origin' => 'https://example.com',
                'output_directory' => $directory . '/public',
                'state_directory' => $directory . '/state',
            ], new ServiceLocator([]));
            $retired = new CommandTester(new PublicationCommand('well-known:generate', $empty));
            $clean = new CommandTester(new PublicationCommand('well-known:clean', $empty));
            self::assertSame(Command::FAILURE, $retired->execute($check));
            self::assertSame(Command::SUCCESS, $clean->execute(['--dry-run' => true]));
            self::assertStringContainsString('remove .well-known/gpc.json', $clean->getDisplay());
            self::assertSame($body, file_get_contents($path));
            $acme = $directory . '/public/.well-known/acme-challenge/token';
            (new Filesystem())->dumpFile($acme, 'token');
            file_put_contents($path, 'manual edit');
            self::assertSame(Command::FAILURE, $clean->execute([]));
            self::assertSame('manual edit', file_get_contents($path));
            file_put_contents($path, $body);
            self::assertSame(Command::SUCCESS, $clean->execute([]));
            self::assertFileDoesNotExist($path);
            self::assertSame('token', file_get_contents($acme));
            self::assertSame(Command::SUCCESS, $retired->execute($check));
        });
    }

    public function testStatusHandlesEmptyConfiguration(): void
    {
        $command = new PublicationCommand('well-known:status', new ConfiguredPublications([], new ServiceLocator([])));
        $tester = new CommandTester($command);
        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('No well-known endpoints configured.', $tester->getDisplay());
    }

    public function testDisabledRecipeWithProductionCache(): void
    {
        $recipe = __DIR__ . '/../docs/flex/alianet/well-known-bundle/0.1/config/packages/well_known.yaml';
        $this->withApplication($recipe, static function (TestKernel $kernel, string $directory): void {
            $warmer = new CommandTester((new Application($kernel))->find('cache:warmup'));
            self::assertSame(Command::SUCCESS, $warmer->execute([]), $warmer->getDisplay());
            self::assertFileExists($kernel->getCacheDir() . '/url_matching_routes.php');
            $kernel->shutdown();

            $application = new Application($kernel);
            foreach (array_keys(PublicationCommand::DESCRIPTIONS) as $name) {
                $tester = new CommandTester($application->find($name));
                self::assertSame(Command::SUCCESS, $tester->execute([]), $tester->getDisplay());
            }

            $router = $kernel->getContainer()->get('router');
            self::assertInstanceOf(RouterInterface::class, $router);
            foreach (array_keys($router->getRouteCollection()->all()) as $name) {
                self::assertStringStartsNotWith('well_known.', $name);
            }
            self::assertDirectoryDoesNotExist($directory . '/public/.well-known');
            self::assertFileDoesNotExist($directory . '/state/manifest.json');
        });
    }

    public function testGeneratePreviewsPublishesAndProtectsUnmanagedFiles(): void
    {
        $this->withApplication([
            'output_directory' => '%kernel.project_dir%/public',
            'state_directory' => '%kernel.project_dir%/state',
            'endpoints' => self::STATIC_ENDPOINT + ['security.txt' => ['fields' => ['contact' => ['unused']]]],
        ], static function (TestKernel $kernel, string $directory): void {
            $application = new Application($kernel);
            $status = new CommandTester($application->find('well-known:status'));
            self::assertSame(Command::SUCCESS, $status->execute([]));
            self::assertStringContainsString('gpc.json static enabled', $status->getDisplay());
            self::assertStringContainsString('security.txt static disabled', $status->getDisplay());

            $generate = new CommandTester($application->find('well-known:generate'));
            $doctor = new CommandTester($application->find('well-known:doctor'));
            $path = $directory . '/public/.well-known/gpc.json';
            $manifest = $directory . '/state/manifest.json';
            self::assertSame(Command::SUCCESS, $doctor->execute([]), $doctor->getDisplay());
            self::assertSame(Command::SUCCESS, $generate->execute(['--dry-run' => true]), $generate->getDisplay());
            self::assertStringContainsString('create .well-known/gpc.json', $generate->getDisplay());
            self::assertFileDoesNotExist($path);
            self::assertFileDoesNotExist($manifest);
            self::assertFileDoesNotExist($directory . '/state/publication.lock');

            $filesystem = new Filesystem();
            $acme = $directory . '/public/.well-known/acme-challenge/token';
            $filesystem->dumpFile($acme, 'acme-token');
            $filesystem->dumpFile($path, 'unmanaged');
            self::assertSame(Command::FAILURE, $doctor->execute([]));
            self::assertSame(Command::FAILURE, $generate->execute([]));
            self::assertStringContainsString('conflict .well-known/gpc.json', $generate->getDisplay());
            self::assertSame('unmanaged', file_get_contents($path));
            self::assertFileDoesNotExist($manifest);

            $filesystem->remove($path);
            self::assertSame(Command::SUCCESS, $generate->execute([]), $generate->getDisplay());
            self::assertStringContainsString('"gpc":true', (string) file_get_contents($path));
            self::assertFileExists($manifest);
            self::assertSame('acme-token', file_get_contents($acme));
            self::assertFileDoesNotExist($directory . '/public/.well-known/security.txt');
            self::assertSame(Command::SUCCESS, $generate->execute([]));
            self::assertSame('', $generate->getDisplay());
        });
    }

    public function testValidationRejectsInvalidStaticAndHttpConfiguration(): void
    {
        $this->withApplication([
            'endpoints' => ['gpc.json' => ['enabled' => true]],
        ], static function (TestKernel $kernel): void {
            $tester = new CommandTester((new Application($kernel))->find('well-known:validate'));
            self::assertSame(Command::FAILURE, $tester->execute([]));
            self::assertStringContainsString('gpc', $tester->getDisplay());
        });

        $this->withApplication([
            'endpoints' => ['change-password' => ['enabled' => true, 'mode' => 'redirect', 'route' => 'missing']],
        ], static function (TestKernel $kernel): void {
            $tester = new CommandTester((new Application($kernel))->find('well-known:validate'));
            self::assertSame(Command::FAILURE, $tester->execute([]));
            self::assertStringContainsString('missing', $tester->getDisplay());
        });
    }

    public function testAssessmentReportsRouteWarningsWithoutInstantiatingProviders(): void
    {
        $providers = new ServiceLocator([
            'finger' => static fn() => throw new LogicException('Assessment instantiated a provider.'),
        ]);
        $endpoints = [
            'webfinger' => ['enabled' => true, 'mode' => 'dynamic', 'provider' => 'finger'],
            'caldav' => ['enabled' => true, 'mode' => 'redirect', 'location' => '/dav'],
            'matrix/client' => ['enabled' => true, 'mode' => 'dynamic', 'homeserver' => 'https://matrix.example.com'],
            'matrix/server' => ['enabled' => true, 'mode' => 'dynamic', 'server' => 'matrix.example.com'],
            'carddav' => ['enabled' => false, 'mode' => 'redirect'],
            'unknown' => ['enabled' => true, 'mode' => 'external'],
        ];

        foreach (['strict', 'development', 'testing'] as $profile) {
            $publications = new ConfiguredPublications([
                'origin' => 'http://localhost:8080',
                'validation_profile' => $profile,
                'endpoints' => $endpoints,
            ], $providers);
            foreach (['validate', 'doctor'] as $operation) {
                $tester = new CommandTester(new PublicationCommand('well-known:' . $operation, $publications));
                self::assertSame($profile === 'strict' ? Command::FAILURE : Command::SUCCESS, $tester->execute([]));
                $display = $tester->getDisplay();
                $severity = $profile === 'strict' ? 'error' : 'warning';
                foreach (['webfinger', 'caldav', 'matrix/client', 'matrix/server'] as $id) {
                    self::assertStringContainsString("$severity http://localhost:8080 $id  invalid_origin", $display);
                }
                self::assertStringContainsString('Production readiness: unverified', $display);
                self::assertStringNotContainsString('carddav', $display);
                self::assertStringContainsString('unknown unknown_resource_id', $display);
                self::assertSame(Command::FAILURE, $tester->execute(['--strict' => true]));
            }
        }
    }

    public function testDiscoveryAssessmentUsesConfiguredMode(): void
    {
        foreach (['static', 'dynamic'] as $mode) {
            $publications = new ConfiguredPublications([
                'origin' => 'https://example.com',
                'endpoints' => ['oauth-protected-resource' => [
                    'enabled' => true,
                    'mode' => $mode,
                    'fields' => ['resource' => 'https://example.com/Tenant/'],
                ]],
            ], new ServiceLocator([]));
            $tester = new CommandTester(new PublicationCommand('well-known:validate', $publications));
            self::assertSame($mode === 'static' ? Command::FAILURE : Command::SUCCESS, $tester->execute([]));
            if ($mode !== 'static') {
                continue;
            }

            self::assertStringContainsString('unsupported_static_path', $tester->getDisplay());
        }
    }

    public function testGenerationRequiresPrivateStateDirectory(): void
    {
        $this->withApplication([
            'output_directory' => '%kernel.project_dir%/public',
            'endpoints' => self::STATIC_ENDPOINT,
        ], static function (TestKernel $kernel, string $directory): void {
            $application = new Application($kernel);
            $validate = new CommandTester($application->find('well-known:validate'));
            self::assertSame(Command::SUCCESS, $validate->execute([]));
            foreach (['generate', 'doctor'] as $name) {
                $tester = new CommandTester($application->find('well-known:' . $name));
                self::assertSame(Command::FAILURE, $tester->execute([]));
                self::assertStringContainsString('requires state_directory', $tester->getDisplay());
            }
            self::assertDirectoryDoesNotExist($directory . '/public/.well-known');
        });
    }

    public function testSharedTargetsFailBeforeWriting(): void
    {
        $target = [
            'output_directory' => '%kernel.project_dir%/public',
            'state_directory' => '%kernel.project_dir%/state',
            'endpoints' => self::STATIC_ENDPOINT,
        ];
        $this->withApplication($target + ['hosts' => ['other.example' => $target]], static function (
            TestKernel $kernel,
            string $directory,
        ): void {
            $tester = new CommandTester((new Application($kernel))->find('well-known:generate'));
            self::assertSame(Command::FAILURE, $tester->execute([]));
            self::assertStringContainsString('separate public and state', $tester->getDisplay());
            self::assertDirectoryDoesNotExist($directory . '/public/.well-known');
            self::assertFileDoesNotExist($directory . '/state/manifest.json');
        });
    }

    /** @param array<string, mixed> $fields */
    private function checkWithdrawal(string $id, string $origin, array $fields): void
    {
        foreach (['static', 'dynamic', 'external'] as $mode) {
            $settings = ['enabled' => true, 'mode' => $mode];
            if ($mode !== 'external') {
                $settings['fields'] = $fields;
            }
            $this->withApplication([
                'origin' => $origin,
                'output_directory' => '%kernel.project_dir%/public',
                'state_directory' => '%kernel.project_dir%/state',
                'endpoints' => [$id => $settings],
            ], static function (TestKernel $kernel): void {
                $app = new Application($kernel);
                foreach (['validate', 'doctor'] as $name) {
                    $tester = new CommandTester($app->find('well-known:' . $name));
                    self::assertSame(Command::SUCCESS, $tester->execute([]), $tester->getDisplay());
                    self::assertSame(1, substr_count($tester->getDisplay(), 'deprecated_registration'));
                    self::assertSame(Command::FAILURE, $tester->execute(['--strict' => true]));
                }
            });
        }
    }

    /**
     * @param array<string, mixed>|string $configuration
     * @param callable(TestKernel, string): void $test
     */
    private function withApplication(array|string $configuration, callable $test): void
    {
        $filesystem = new Filesystem();
        $directory = sys_get_temp_dir() . '/well-known-console-' . bin2hex(random_bytes(12));
        $filesystem->mkdir([$directory . '/public', $directory . '/state']);
        if (\is_array($configuration)) {
            $configuration += ['origin' => 'https://example.com'];
        }

        $kernel = new TestKernel($directory, $configuration, debug: false, environment: 'prod');
        $previousHandler = set_exception_handler(null);
        restore_exception_handler();
        try {
            $test($kernel, $directory);
        } finally {
            $kernel->shutdown();
            $currentHandler = set_exception_handler(null);
            restore_exception_handler();
            if ($currentHandler !== $previousHandler) {
                restore_exception_handler();
            }
            $filesystem->remove($directory);
        }
    }
}
