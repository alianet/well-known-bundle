<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Routing;

use Alianet\WellKnownBundle\Http\WellKnownController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Matcher\RequestMatcherInterface;
use Symfony\Component\Routing\RouterInterface;

/** Match before RouterListener records the full request URI and route parameters. */
final readonly class AcmeRequestListener
{
    public function __construct(private RouterInterface $router) {}

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $path = $request->getPathInfo();
        if (!str_starts_with($path, '/.well-known/acme-challenge/') || $request->attributes->has('_controller')) {
            return;
        }

        $context = $this->router->getContext();
        try {
            $this->router->setContext((clone $context)->fromRequest($request));
            /** @var array<string, mixed> $match */
            $match = $this->router instanceof RequestMatcherInterface
                ? $this->router->matchRequest($request)
                : $this->router->match($path);
        } catch (MethodNotAllowedException) {
            // An application route owns this path. Preserve its method handling.
            return;
        } catch (ResourceNotFoundException) {
            $event->setResponse(new Response('', 404, ['Cache-Control' => 'no-store']));

            return;
        } finally {
            $this->router->setContext($context);
        }
        if (($match['_controller'] ?? null) !== WellKnownController::class) {
            return;
        }

        unset($match['token']);
        $request->attributes->add($match);
        $request->attributes->set('_route_params', []);
    }
}
