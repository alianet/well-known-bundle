<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnown\Http\EndpointContext;
use Alianet\WellKnown\Http\EndpointResult;
use Alianet\WellKnown\Http\PathParameter;
use Alianet\WellKnown\Http\ServiceDefinition;
use Alianet\WellKnown\Http\ServicePath;
use Alianet\WellKnown\Http\ServiceProvider;
use RuntimeException;

final class BinaryProvider implements ServiceProvider
{
    public function definition(): ServiceDefinition
    {
        return new ServiceDefinition(
            new ServicePath('est', ['test', new PathParameter('id', '[a-z]+')]),
            ['GET', 'POST', 'HEAD'],
            [200, 202],
            ['Content-Type'],
            2,
        );
    }

    /** @param array<string, string> $parameters */
    public function handle(EndpointContext $request, array $parameters): EndpointResult
    {
        return match ($parameters['id']) {
            'error' => throw new RuntimeException('secret'),
            'cookie' => new EndpointResult(200, ['Set-Cookie' => ['secret']]),
            default => new EndpointResult(
                $request->method === 'POST' ? 202 : 200,
                ['Content-Type' => ['application/octet-stream']],
                $parameters['id'] . ($request->headers['x-test'][0] ?? '') . $request->body,
            ),
        };
    }
}
