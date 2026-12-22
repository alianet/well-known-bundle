<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnown\Http\CyclicTriggerHandler;
use RuntimeException;

final class TriggerApplication implements CyclicTriggerHandler
{
    public function trigger(string $origin): void
    {
        if ($origin === 'https://busy.example:443') {
            throw new RuntimeException('Sensitive internal details.');
        }
    }
}
