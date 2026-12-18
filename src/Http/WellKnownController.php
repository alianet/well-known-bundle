<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Http;

use Alianet\WellKnown\Http\EndpointContext;
use Alianet\WellKnown\Http\EndpointResolver;
use Alianet\WellKnown\Http\Origin;
use Alianet\WellKnownBundle\Configuration\ConfiguredPublications;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class WellKnownController
{
    private ?EndpointResolver $resolver = null;

    public function __construct(private readonly ConfiguredPublications $publications) {}

    public function __invoke(Request $request, ?string $_well_known_origin = null): Response
    {
        $origin = $request->getSchemeAndHttpHost();
        if (
            $request->getBaseUrl() !== ''
            || (
                $_well_known_origin !== null
                && Origin::fromString($_well_known_origin)->key() !== Origin::tryFromString($origin)?->key()
            )
        ) {
            throw new NotFoundHttpException();
        }

        $context = new EndpointContext(
            $origin,
            $request->getRealMethod(),
            $request->getPathInfo(),
            $request->server->getString('QUERY_STRING'),
        );
        $this->resolver ??= $this->publications->createResolver();
        $result = $this->resolver->resolve($context) ?? throw new NotFoundHttpException();

        return EndpointResponseAdapter::toResponse($result);
    }
}
