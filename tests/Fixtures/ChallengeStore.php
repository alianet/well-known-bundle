<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnown\Http\AcmeChallengeStore;
use Alianet\WellKnown\Http\Origin;

final class ChallengeStore implements AcmeChallengeStore
{
    public const string TOKEN = 'abcdefghijklmnopqrstuvwxyz_0123456789-ABCDE';

    public function lookup(Origin $origin, string $token): ?string
    {
        return $origin->canonical() === 'http://example.org' && $token === self::TOKEN
            ? self::TOKEN . '.' . str_repeat('A', 43) : null;
    }
}
