<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Fixtures;

use Alianet\WellKnown\Http\WebFingerProvider;
use Alianet\WellKnown\Http\WebFingerRecord;

final readonly class ProfileProvider implements WebFingerProvider
{
    public function __construct(private string $profile) {}

    public function find(string $resource): WebFingerRecord
    {
        return new WebFingerRecord($resource, [['rel' => 'profile-page', 'href' => $this->profile]]);
    }
}
