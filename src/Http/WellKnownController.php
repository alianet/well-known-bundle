<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Http;

use Alianet\WellKnown\Http\EndpointContext;
use Alianet\WellKnown\Http\EndpointResolver;
use Alianet\WellKnown\Http\Origin;
use Alianet\WellKnown\Http\ServiceResolver;
use Alianet\WellKnownBundle\Configuration\ConfiguredPublications;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class WellKnownController
{
    private ?ServiceResolver $services = null;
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
            return self::missing($request);
        }

        $context = new EndpointContext(
            $origin,
            $request->getRealMethod(),
            $request->getPathInfo(),
            $request->server->getString('QUERY_STRING'),
            self::headers($request->headers->all()),
        );
        if ($this->resolver === null) {
            $this->services = $this->publications->createServiceResolver();
            $this->resolver = $this->publications->createResolver();
        }
        $result = $this->resolver->resolve($context)
            ?? $this->services?->resolve($context, static function (int $limit) use ($request): string {
                $body = stream_get_contents($request->getContent(true), $limit);
                if ($body === false) {
                    throw new RuntimeException('Request body unavailable.');
                }

                return $body;
            });

        return $result === null ? self::missing($request) : EndpointResponseAdapter::toResponse($result);
    }

    private static function missing(Request $request): Response
    {
        if (str_starts_with($request->getPathInfo(), '/.well-known/acme-challenge/')) {
            return new Response('', 404, ['Cache-Control' => 'no-store']);
        }

        throw new NotFoundHttpException();
    }

    /**
     * @param array<array-key, list<string|null>> $headers
     * @return array<string, list<string>>
     */
    private static function headers(array $headers): array
    {
        $result = [];
        foreach ($headers as $name => $values) {
            if (!\is_string($name)) {
                continue;
            }

            $result[$name] = array_values(array_filter($values, 'is_string'));
        }

        return $result;
    }
}
