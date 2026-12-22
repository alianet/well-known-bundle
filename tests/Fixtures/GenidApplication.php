<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnown\Http\GenidDescription;
use Alianet\WellKnown\Http\GenidHandler;
use Alianet\WellKnown\Http\Origin;

final class GenidApplication implements GenidHandler
{
    public function lookup(Origin $origin, string $id): ?GenidDescription
    {
        return $id === 'node' ? new GenidDescription('[]', 'application/ld+json') : null;
    }
}
