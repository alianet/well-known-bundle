<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnown\Http\EndpointResult;
use Alianet\WellKnown\Http\OhttpGatewayHandler;
use Alianet\WellKnown\Http\Origin;

final class OhttpApplication implements OhttpGatewayHandler
{
    public const string KEYS = "\x00\x29\x01\x00\x20" . '01234567890123456789012345678901' . "\x00\x04\x00\x01\x00\x01";

    public function keyConfigurations(Origin $origin): string
    {
        return self::KEYS;
    }

    public function encapsulateResponse(Origin $origin, string $request): EndpointResult
    {
        return new EndpointResult(200, body: strrev($request));
    }
}
