<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\DependencyInjection;

use Alianet\WellKnown\Http\Route;
use Alianet\WellKnown\Wire;
use Alianet\WellKnownClient\Discovery\AtprotoDiscovery;
use Alianet\WellKnownClient\Discovery\ChangePasswordDiscovery;
use Alianet\WellKnownClient\Discovery\DavDiscovery;
use Alianet\WellKnownClient\Discovery\MtaStsDiscovery;
use Alianet\WellKnownClient\Discovery\OAuthResourceDiscovery;
use Alianet\WellKnownClient\Discovery\OAuthServerDiscovery;
use Alianet\WellKnownClient\Discovery\OpenIdDiscovery;
use Alianet\WellKnownClient\Discovery\WebFingerDiscovery;
use Alianet\WellKnownClient\Network\BoundedDnsResolver;
use Alianet\WellKnownClient\Network\DestinationPolicy;
use Alianet\WellKnownClient\Reader\AppleAssociationReader;
use Alianet\WellKnownClient\Reader\AssetLinksReader;
use Alianet\WellKnownClient\Reader\JwksReader;
use Alianet\WellKnownClient\Reader\SecurityTxtReader;
use Alianet\WellKnownClient\Reader\WellKnownReader;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/** @internal */
final class ClientServices
{
    public static function registerIfEnabled(ContainerBuilder $container, bool|string $enabled): void
    {
        if ($enabled === false) {
            return;
        }
        if ($enabled !== true) {
            throw new InvalidConfigurationException('well_known.client.enabled must be a boolean known at container build time.');
        }
        if (!class_exists(WellKnownReader::class)) {
            throw new InvalidConfigurationException('well_known.client.enabled requires alianet/well-known-client.');
        }
        if (!self::supportsReaderApi()) {
            throw new InvalidConfigurationException('The Client requires Core WireParser and ResponseHeaderPolicy with header comparison, parser limits and JWKS assessment.');
        }

        $dns = new Reference(BoundedDnsResolver::class);
        $container->register(BoundedDnsResolver::class)->addArgument(new Definition(DisabledDnsExchange::class));
        $container->register(DestinationPolicy::class)
            ->setFactory([DestinationPolicy::class, 'publicHttps'])
            ->addArgument($dns);
        $container->register(WellKnownReader::class)->addArgument(new Reference(DestinationPolicy::class));

        $reader = new Reference(WellKnownReader::class);
        foreach ([
            SecurityTxtReader::class, AssetLinksReader::class, AppleAssociationReader::class, JwksReader::class,
            OpenIdDiscovery::class, OAuthServerDiscovery::class, OAuthResourceDiscovery::class,
            ChangePasswordDiscovery::class, WebFingerDiscovery::class,
        ] as $class) {
            $container->register($class)->addArgument($reader);
        }
        foreach ([AtprotoDiscovery::class, MtaStsDiscovery::class] as $class) {
            $container->register($class)->setArguments([$reader, $dns]);
        }
        foreach ([Route::CalDav, Route::CardDav] as $route) {
            $container->register('well_known.client.' . $route->value, DavDiscovery::class)
                ->setArguments([$reader, $dns, $route]);
        }
    }

    private static function supportsReaderApi(): bool
    {
        if (!interface_exists(Wire\WireParser::class) || !enum_exists(Wire\HeaderValueComparison::class)) {
            return false;
        }

        foreach ([
            Wire\ResponseHeaderPolicy::class => 'forStandard',
            Wire\OpaqueFile::class => 'retain',
            Wire\HeaderRule::class => 'matchesValues',
            Wire\ParseResult::class => 'jwkSet',
            Wire\JwkSetAssessment::class => 'keys',
        ] as $class => $method) {
            if (!method_exists($class, $method)) {
                return false;
            }
        }

        return class_exists(Wire\ParseLimits::class)
            && property_exists(Wire\ParseContext::class, 'limits')
            && class_exists(Wire\JsonDocumentParser::class)
            && class_exists(Wire\TextParser::class);
    }
}
