<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests;

use Alianet\WellKnown\Wire\ResponseHeaderPolicy;
use Alianet\WellKnown\Wire\WireParser;
use Alianet\WellKnownBundle\Configuration\ConfiguredPublications;
use Alianet\WellKnownBundle\DependencyInjection\DisabledDnsExchange;
use Alianet\WellKnownBundle\DependencyInjection\WellKnownExtension;
use Alianet\WellKnownClient\Network\DnsExchange;
use Alianet\WellKnownClient\Reader\WellKnownReader;
use Alianet\WellKnownClient\Result\ResultCode;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class ClientServicesTest extends TestCase
{
    public function testPublishingDoesNotLoadClientTypes(): void
    {
        $autoload = static function (string $class): void {
            if (!str_starts_with($class, 'Alianet\\WellKnownClient\\')) {
                return;
            }

            self::fail('Attempted to load a Client class while disabled.');
        };
        spl_autoload_register($autoload, prepend: true);
        try {
            foreach ([[], ['client' => []], ['client' => ['enabled' => false]], ['client' => ['enabled' => null]]] as $options) {
                $container = new ContainerBuilder();
                $publication = [
                    'origin' => 'https://site.example',
                    'endpoints' => ['change-password' => ['enabled' => true, 'mode' => 'redirect', 'location' => '/change']],
                ];
                (new WellKnownExtension())->load([$publication + $options], $container);
                self::assertFalse($container->has(WellKnownReader::class));
                self::assertFalse($container->has('well_known.client.caldav'));
                $config = $container->getDefinition(ConfiguredPublications::class)->getArgument(0);
                self::assertIsArray($config);
                self::assertArrayNotHasKey('client', $config);
                self::assertSame($publication['origin'], $config['origin']);
            }
        } finally {
            spl_autoload_unregister($autoload);
        }
    }

    public function testDnsAdapterRequiresTheClientAndNeverSendsQueries(): void
    {
        if (!interface_exists(DnsExchange::class)) {
            self::assertFalse(class_exists(DisabledDnsExchange::class));
            return;
        }

        self::assertSame(ResultCode::TransportDisabled, (new DisabledDnsExchange())->exchange('query', hrtime(true) + 1_000_000));
    }

    public function testExplicitOptInChecksTheInstalledPackages(): void
    {
        if (!class_exists(WellKnownReader::class)) {
            $this->expectException(InvalidConfigurationException::class);
            $this->expectExceptionMessage('alianet/well-known-client');
        } elseif (!interface_exists(WireParser::class) || !class_exists(ResponseHeaderPolicy::class)) {
            $this->expectException(InvalidConfigurationException::class);
            $this->expectExceptionMessage('WireParser and ResponseHeaderPolicy');
        }

        $container = new ContainerBuilder();
        (new WellKnownExtension())->load([['client' => ['enabled' => true]]], $container);
        self::assertTrue($container->hasDefinition(WellKnownReader::class));
        self::assertFalse($container->getDefinition(WellKnownReader::class)->isPublic());
    }

    public function testClientCannotBeEnabledForAnIndividualPublicationHost(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        (new WellKnownExtension())->load([[
            'hosts' => ['site.example' => ['client' => ['enabled' => true]]],
        ]], new ContainerBuilder());
    }

    public function testRuntimePlaceholderCannotEnableClientServices(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new WellKnownExtension());
        $container->loadFromExtension('well_known', ['client' => ['enabled' => '%env(bool:CLIENT_ENABLED)%']]);

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('well_known.client.enabled');
        $container->compile();
    }
}
