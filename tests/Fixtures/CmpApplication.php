<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnown\Http\CmpHandler;
use Alianet\WellKnown\Http\EndpointContext;
use Alianet\WellKnown\Http\EndpointResult;

final class CmpApplication implements CmpHandler
{
    public function handle(EndpointContext $request, ?string $profile, ?string $operation): EndpointResult
    {
        return $profile === 'devices' && $operation === 'certification'
            ? new EndpointResult(200, body: "\xff" . $request->body)
            : new EndpointResult(403);
    }
}
