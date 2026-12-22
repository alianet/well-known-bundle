<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Routing;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/** Prevent Symfony's automatic slash redirects from copying the query into Location. */
final class IdpProxyRequestListener
{
    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $path = $request->attributes->get('_well_known_idp_path');
        if ($path === null || $request->getPathInfo() === $path) {
            return;
        }

        $event->setResponse(new Response('', 404, ['Cache-Control' => 'no-store']));
    }
}
