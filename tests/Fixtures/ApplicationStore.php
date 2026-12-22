<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnown\Http\AppSpecificFile;
use Alianet\WellKnown\Http\AppSpecificStore;
use Alianet\WellKnown\Http\Origin;

final class ApplicationStore implements AppSpecificStore
{
    public function lookup(Origin $origin, string $name): ?AppSpecificFile
    {
        return $origin->canonical() === 'https://client.example' && $name === 'com.example.info.json'
            ? new AppSpecificFile('{}', 'application/json') : null;
    }
}
