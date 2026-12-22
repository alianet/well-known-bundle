<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnown\Http\NiHandler;
use Alianet\WellKnown\Http\NiObject;
use Alianet\WellKnown\Http\Origin;

final class NiApplication implements NiHandler
{
    public function lookup(Origin $origin, string $algorithm, string $digest): ?NiObject
    {
        return $digest === 'AAAAAA' ? null : new NiObject('Hello World!');
    }
}
