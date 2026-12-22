<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Routing;

use Alianet\WellKnown\Http\Origin;
use Alianet\WellKnownBundle\Configuration\ConfiguredPublications;
use Alianet\WellKnownBundle\Http\WellKnownController;
use Symfony\Component\Config\Loader\Loader;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

final class WellKnownRouteLoader extends Loader
{
    public function __construct(private readonly ConfiguredPublications $publications)
    {
        parent::__construct();
    }

    public function supports(mixed $resource, ?string $type = null): bool
    {
        return $resource === '.' && $type === 'well_known';
    }

    // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter -- Symfony loader contract.
    public function load(mixed $resource, ?string $type = null): RouteCollection
    {
        $routes = new RouteCollection();
        foreach ($this->publications->httpRoutes() as ['origin' => $origin, 'path' => $path]) {
            $parsed = Origin::fromString($origin);
            // Symfony's host matcher omits the port. The resolver selects the full origin.
            // IPv6 spelling is not origin identity. Core checks the complete normalized
            // origin before serving; share only the exact configured path across IPv6 hosts.
            $ipv6 = str_starts_with($parsed->host, '[');
            $host = $ipv6 ? '{_well_known_ipv6}' : $parsed->host;
            $name = 'well_known.' . hash('sha256', $host . $path);
            $defaults = ['_controller' => WellKnownController::class];
            if (str_starts_with($path, '/.well-known/idp-proxy/')) {
                $defaults['_well_known_idp_path'] = $path;
            }
            $route = new Route(
                path: $path,
                defaults: $defaults,
                requirements: $ipv6 ? ['_well_known_ipv6' => '\[[0-9a-fA-F:.]+\]'] : [],
                host: $host,
            );
            $routes->add($name, $route, \PHP_INT_MIN);
        }

        return $routes;
    }
}
