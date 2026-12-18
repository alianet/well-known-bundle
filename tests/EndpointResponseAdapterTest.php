<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests;

use Alianet\WellKnown\Http\EndpointResult;
use Alianet\WellKnownBundle\Http\EndpointResponseAdapter;
use PHPUnit\Framework\TestCase;

final class EndpointResponseAdapterTest extends TestCase
{
    public function testTransfersStatusBodyAndMultipleHeaderValues(): void
    {
        $result = new EndpointResult(200, [
            'Content-Type' => ['application/jrd+json'],
            'Link' => ['</a>; rel="first"', '</b>; rel="next"'],
            'Cache-Control' => ['no-store'],
        ], '{}');

        $response = EndpointResponseAdapter::toResponse($result);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('{}', $response->getContent());
        self::assertSame('application/jrd+json', $response->headers->get('Content-Type'));
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
        self::assertSame($result->headers['Link'], $response->headers->all('Link'));
    }

    public function testPreservesRedirectHeadersAndEmptyBody(): void
    {
        $result = new EndpointResult(302, [
            'Location' => ['/account/password'],
            'Cache-Control' => ['no-store'],
        ], '');

        $response = EndpointResponseAdapter::toResponse($result);
        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/account/password', $response->headers->get('Location'));
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
        self::assertSame('', $response->getContent());
    }
}
