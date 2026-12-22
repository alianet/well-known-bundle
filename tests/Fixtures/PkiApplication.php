<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnown\Http\Origin;
use Alianet\WellKnown\Http\PkiProof;
use Alianet\WellKnown\Http\PkiValidationHandler;

final class PkiApplication implements PkiValidationHandler
{
    public function lookup(Origin $origin, string $filename): ?PkiProof
    {
        return match ($filename) {
            'ca.txt' => new PkiProof($origin, $filename, 'challenge123', 'challenge123'),
            'wrong' => new PkiProof(Origin::fromString('https://other.example'), $filename, 'other123', 'other123'),
            default => null,
        };
    }
}
