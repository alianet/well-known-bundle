<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnown\Http\LookingGlassHandler;
use Alianet\WellKnown\Http\Origin;

final class LookingGlassApplication implements LookingGlassHandler
{
    /**
     * @param array<string, int|string> $parameters
     * @return array<string, mixed>
     */
    public function handle(Origin $origin, string $command, array $parameters): array
    {
        return ['status' => 'success', 'data' => [
            'performed_at' => '2026-01-01T10:11:12Z',
            'runtime' => 0,
            'output' => implode(' ', [$command, $parameters['addr'] ?? '', $parameters['prefix'] ?? '', $parameters['protocol']]),
        ]];
    }
}
