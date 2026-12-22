<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnown\Http\BrskiHandler;
use Alianet\WellKnown\Http\EndpointContext;
use Alianet\WellKnown\Http\EndpointResult;

final class Onboarding implements BrskiHandler
{
    public function handle(string $operation, EndpointContext $request): EndpointResult
    {
        return match ($operation) {
            'requestvoucher' => new EndpointResult(200, [], 'voucher' . $request->body),
            'wrappedcacerts' => new EndpointResult(200, [], '{}'),
            default => new EndpointResult(403),
        };
    }
}
