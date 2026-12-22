<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnown\Http\EndpointContext;
use Alianet\WellKnown\Http\EndpointResult;
use Alianet\WellKnown\Http\HobaHandler;
use SensitiveParameter;

final class HobaApplication implements HobaHandler
{
    /** @param array<string, string> $fields */
    public function handle(#[SensitiveParameter] EndpointContext $request, string $operation, #[SensitiveParameter] array $fields): EndpointResult
    {
        return match ($operation) {
            'register' => new EndpointResult(200, ['Hobareg' => ['regok']]),
            'getchal' => new EndpointResult(200, body: 'YWJj'),
            'logout' => new EndpointResult(204),
            default => new EndpointResult(404),
        };
    }
}
