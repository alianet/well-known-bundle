<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnownBundle\Configuration\ConfiguredPublications;
use Alianet\WellKnownBundle\WellKnownBundle;
use Psr\Log\LogLevel;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Bundle\BundleInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    /** @param array<string, mixed>|string|null $wellKnown */
    public function __construct(
        private readonly string $directory,
        private readonly array|string|null $wellKnown,
        bool $debug = true,
        string $environment = 'test',
    ) {
        parent::__construct($environment, $debug);
    }

    /** @return iterable<BundleInterface> */
    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new WellKnownBundle();
    }

    public function getProjectDir(): string
    {
        return $this->directory;
    }

    public function getCacheDir(): string
    {
        return $this->directory . '/cache';
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'test' => $this->getEnvironment() === 'test',
            'router' => ['utf8' => true],
            'exceptions' => [
                BadRequestHttpException::class => ['log_level' => LogLevel::DEBUG],
                NotFoundHttpException::class => ['log_level' => LogLevel::DEBUG],
            ],
        ]);

        $container->services()->alias('test.well_known', ConfiguredPublications::class)->public();

        if (is_string($this->wellKnown)) {
            $container->import($this->wellKnown);
        } elseif ($this->wellKnown !== null) {
            $container->extension('well_known', $this->wellKnown);
        }
    }

    public function applicationEndpoint(): Response
    {
        return new Response('application route');
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('.', 'well_known');
        if (!is_string($this->wellKnown)) {
            return;
        }
        $routes->add('account_password', '/account/password')->host('first-site.example');
        $routes->add('other_password', '/other/password')->host('second.example');
        $routes->add('app_matrix_server', '/.well-known/matrix/server')
            ->host('first-site.example')->controller('kernel::applicationEndpoint');
        $routes->add('app_acme', '/.well-known/acme-challenge/application-token')
            ->controller('kernel::applicationEndpoint');
    }
}
