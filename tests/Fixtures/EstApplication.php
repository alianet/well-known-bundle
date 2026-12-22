<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnown\Http\EndpointContext;
use Alianet\WellKnown\Http\EndpointResult;
use Alianet\WellKnown\Http\EstHandler;

final class EstApplication implements EstHandler
{
    public function handle(EndpointContext $request, ?string $label, string $operation): EndpointResult
    {
        if ($operation === 'cacerts') {
            return new EndpointResult(200, body: 'MAA=');
        }
        if (($request->headers['authorization'] ?? []) !== ['Bearer sample']) {
            return new EndpointResult(401, ['WWW-Authenticate' => ['Bearer realm="CA"']]);
        }

        return $label === 'devices' && $operation === 'simpleenroll'
            ? new EndpointResult(200, body: $request->body)
            : new EndpointResult(403);
    }
}
