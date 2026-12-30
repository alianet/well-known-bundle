<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests;

use Alianet\WellKnown\Capability\ResourceCatalog;
use DateTimeImmutable;
use PHPUnit\Framework\Assert;
use Symfony\Component\Yaml\Yaml;

final class GuideExample
{
    /** @return array{string, array<string, mixed>} */
    public static function load(string $id): array
    {
        $guide = __DIR__ . '/../docs/standards/' . match (ResourceCatalog::get($id)?->registrationSuffix) {
            'tpcd' => 'tpcd',
            'tor-relay' => 'tor-relay',
            default => str_replace('/', '-', $id),
        } . '.md';
        $contents = (string) file_get_contents($guide);
        if (preg_match('/```yaml\n(.*?)```/s', $contents, $matches) !== 1) {
            Assert::fail('Missing YAML example for ' . $id);
        }
        /** @var array{well_known: array{origin: string, endpoints: array<string, array<string, mixed>>}} $example */
        $example = Yaml::parse($matches[1]);
        $settings = $example['well_known']['endpoints'][$id];
        if ($id === 'dnt-policy.txt') {
            $settings['fields'] = ['content' => file_get_contents(__DIR__ . '/Fixtures/dnt-policy-1.0.txt')];
        }
        if ($id === 'security.txt' || $id === 'probing.txt') {
            Assert::assertIsArray($settings['fields']);
            $settings['fields']['expires'] = (new DateTimeImmutable('+30 days'))->format(\DATE_ATOM);
        }

        return [$example['well_known']['origin'], $settings];
    }
}
