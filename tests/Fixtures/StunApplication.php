<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnown\Http\Origin;
use Alianet\WellKnown\Http\StunKeyHandler;
use Symfony\Component\HttpFoundation\RequestStack;

final readonly class StunApplication implements StunKeyHandler
{
    public function __construct(private RequestStack $requests) {}

    public function authorizeClientCertificate(Origin $origin, string $service, string $name): bool
    {
        $server = $this->requests->getCurrentRequest()?->server;

        return $origin->host === 'as.example' && $service === 'stun'
            && $server?->get('SSL_CLIENT_VERIFY') === 'SUCCESS' && $server->get('SSL_CLIENT_S_DN_CN') === $name;
    }

    /** @return array{key: string, kid: string, exp: int} */
    public function issue(Origin $origin, string $service, string $name): array
    {
        return ['key' => random_bytes(32), 'exp' => time() + 300, 'kid' => 'test'];
    }
}
