<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnown\Http\IdpProxyHandler;
use Alianet\WellKnown\Http\Origin;

final class IdpApplication implements IdpProxyHandler
{
    public function script(Origin $origin, string $protocol): string
    {
        return $protocol === '' ? 'void 1;' : 'void 0;';
    }
}
