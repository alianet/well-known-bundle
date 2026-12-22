<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests;

use Alianet\WellKnown\Http\EndpointContext;
use Alianet\WellKnownBundle\Configuration\AuthoringOptions;
use Alianet\WellKnownBundle\Configuration\ConfiguredPublications;
use Alianet\WellKnownBundle\DependencyInjection\Configuration;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\Container;

final class ConfigurationTest extends TestCase
{
    public function testStunKeyRequiresHandlerOrExternalOwnership(): void
    {
        foreach ([
            ['mode' => 'dynamic'], ['mode' => 'redirect', 'location' => 'https://other.example'], ['mode' => 'static'], ['mode' => 'external', 'provider' => 'x'],
            ['mode' => 'dynamic', 'provider' => 'x', 'fields' => ['key' => 'secret']],
        ] as $settings) {
            try {
                (new Processor())->processConfiguration(new Configuration(), [[
                    'endpoints' => ['stun-key' => ['enabled' => true] + $settings],
                ]]);
                self::fail('Accepted invalid stun-key options.');
            } catch (InvalidConfigurationException $exception) {
                self::assertStringContainsString('stun-key', $exception->getMessage());
            }
        }
        $publications = new ConfiguredPublications([
            'origin' => 'https://registrar.example',
            'endpoints' => ['stun-key' => ['enabled' => true, 'mode' => 'dynamic', 'provider' => 'unknown']],
        ], new Container());
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('well_known.service');
        $publications->createServiceResolver();
    }

    public function testCyclicTriggerRequiresHandlerOrExternalOwnership(): void
    {
        foreach ([
            ['mode' => 'dynamic'], ['mode' => 'redirect', 'location' => 'https://other.example'], ['mode' => 'static'], ['mode' => 'external', 'provider' => 'x'],
            ['provider' => 'x', 'profiles' => ['a/b']], ['provider' => 'x', 'profiles' => 'invalid'],
        ] as $settings) {
            try {
                (new Processor())->processConfiguration(new Configuration(), [[
                    'endpoints' => ['cyclic-trigger' => ['enabled' => true] + $settings],
                ]]);
                self::fail('Accepted invalid cyclic-trigger options.');
            } catch (InvalidConfigurationException $exception) {
                self::assertStringContainsString('cyclic-trigger', $exception->getMessage());
            }
        }
        $publications = new ConfiguredPublications([
            'origin' => 'https://registrar.example',
            'endpoints' => ['cyclic-trigger' => ['enabled' => true, 'mode' => 'dynamic', 'provider' => 'unknown']],
        ], new Container());
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('well_known.service');
        $publications->createServiceResolver();
    }

    public function testHobaTransportProfiles(): void
    {
        foreach (['development', 'testing', 'strict'] as $profile) {
            $publications = new ConfiguredPublications([
                'origin' => 'http://auth:8080',
                'validation_profile' => $profile,
                'endpoints' => ['hoba' => ['enabled' => true, 'mode' => 'redirect', 'location' => '/auth']],
            ], new Container());
            if ($profile === 'strict') {
                $this->expectException(InvalidArgumentException::class);
                $this->expectExceptionMessage('HTTPS');
            }
            self::assertCount(3, iterator_to_array($publications->httpRoutes()));
        }
    }

    public function testLookingGlassTransportProfiles(): void
    {
        foreach (['development', 'testing', 'strict'] as $profile) {
            $publications = new ConfiguredPublications([
                'origin' => 'http://auth:8080',
                'validation_profile' => $profile,
                'endpoints' => ['looking-glass' => ['enabled' => true, 'mode' => 'redirect', 'location' => '/auth']],
            ], new Container());
            if ($profile === 'strict') {
                $this->expectException(InvalidArgumentException::class);
                $this->expectExceptionMessage('HTTPS');
            }
            self::assertCount(11, iterator_to_array($publications->httpRoutes()));
        }
    }

    public function testEstTransportProfiles(): void
    {
        foreach (['development', 'testing', 'strict'] as $profile) {
            $publications = new ConfiguredPublications([
                'origin' => 'http://enrollment:8080',
                'validation_profile' => $profile,
                'endpoints' => ['est' => ['enabled' => true, 'mode' => 'redirect', 'location' => 'https://ca.example']],
            ], new Container());
            if ($profile === 'strict') {
                $this->expectException(InvalidArgumentException::class);
                $this->expectExceptionMessage('HTTPS');
            }
            self::assertCount(4, iterator_to_array($publications->httpRoutes()));
        }
    }

    public function testIdpProxyRequiresExplicitHandlerOrDestination(): void
    {
        foreach ([
            ['mode' => 'dynamic'], ['mode' => 'redirect'], ['mode' => 'external', 'provider' => 'x'],
            ['provider' => 'x', 'protocols' => ['a/b']], ['provider' => 'x', 'protocols' => null],
            ['mode' => 'external', 'protocols' => ['x']], ['mode' => 'static'], ['mode' => 'dynamic', 'location' => '/auth'],
        ] as $settings) {
            try {
                (new Processor())->processConfiguration(new Configuration(), [[
                    'endpoints' => ['idp-proxy' => ['enabled' => true] + $settings],
                ]]);
                self::fail('Accepted invalid IDP-PROXY options.');
            } catch (InvalidConfigurationException $exception) {
                self::assertStringContainsString('IDP-PROXY', $exception->getMessage());
            }
        }
        $publications = new ConfiguredPublications([
            'origin' => 'https://registrar.example',
            'endpoints' => ['idp-proxy' => ['enabled' => true, 'mode' => 'dynamic', 'provider' => 'unknown']],
        ], new Container());
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('well_known.service');
        $publications->createServiceResolver();
    }

    public function testHobaRequiresExplicitHandlerOrDestination(): void
    {
        foreach ([
            ['mode' => 'dynamic'], ['mode' => 'redirect'], ['mode' => 'external', 'provider' => 'x'],
            ['mode' => 'static'], ['mode' => 'dynamic', 'location' => '/auth'],
        ] as $settings) {
            try {
                (new Processor())->processConfiguration(new Configuration(), [[
                    'endpoints' => ['hoba' => ['enabled' => true] + $settings],
                ]]);
                self::fail('Accepted invalid HOBA options.');
            } catch (InvalidConfigurationException $exception) {
                self::assertStringContainsString('HOBA', $exception->getMessage());
            }
        }
        $publications = new ConfiguredPublications([
            'origin' => 'https://registrar.example',
            'endpoints' => ['hoba' => ['enabled' => true, 'mode' => 'dynamic', 'provider' => 'unknown']],
        ], new Container());
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('well_known.service');
        $publications->createServiceResolver();
    }

    public function testLookingGlassRequiresExplicitHandlerOrDestination(): void
    {
        foreach ([
            ['mode' => 'dynamic'], ['mode' => 'redirect'], ['mode' => 'external', 'provider' => 'x'],
            ['mode' => 'static'], ['mode' => 'dynamic', 'location' => '/auth'],
        ] as $settings) {
            try {
                (new Processor())->processConfiguration(new Configuration(), [[
                    'endpoints' => ['looking-glass' => ['enabled' => true] + $settings],
                ]]);
                self::fail('Accepted invalid LOOKING-GLASS options.');
            } catch (InvalidConfigurationException $exception) {
                self::assertStringContainsString('LOOKING-GLASS', $exception->getMessage());
            }
        }
        $publications = new ConfiguredPublications([
            'origin' => 'https://registrar.example',
            'endpoints' => ['looking-glass' => ['enabled' => true, 'mode' => 'dynamic', 'provider' => 'unknown']],
        ], new Container());
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('well_known.service');
        $publications->createServiceResolver();
    }

    public function testPkiValidationRequiresExplicitHandlerOrDestination(): void
    {
        foreach ([
            ['mode' => 'dynamic'], ['mode' => 'redirect'], ['mode' => 'external', 'provider' => 'x'],
            ['mode' => 'static'], ['mode' => 'dynamic', 'location' => '/proofs'],
        ] as $settings) {
            try {
                (new Processor())->processConfiguration(new Configuration(), [[
                    'endpoints' => ['pki-validation' => ['enabled' => true] + $settings],
                ]]);
                self::fail('Accepted invalid PKI-VALIDATION options.');
            } catch (InvalidConfigurationException $exception) {
                self::assertStringContainsString('PKI-VALIDATION', $exception->getMessage());
            }
        }
        $publications = new ConfiguredPublications([
            'origin' => 'https://registrar.example',
            'endpoints' => ['pki-validation' => ['enabled' => true, 'mode' => 'dynamic', 'provider' => 'unknown']],
        ], new Container());
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('well_known.service');
        $publications->createServiceResolver();
    }

    public function testGenidRequiresExplicitHandlerOrDestination(): void
    {
        foreach ([
            ['mode' => 'dynamic'], ['mode' => 'redirect'], ['mode' => 'external', 'provider' => 'x'],
            ['mode' => 'static'], ['mode' => 'dynamic', 'location' => '/rdf'],
        ] as $settings) {
            try {
                (new Processor())->processConfiguration(new Configuration(), [[
                    'endpoints' => ['genid' => ['enabled' => true] + $settings],
                ]]);
                self::fail('Accepted invalid GENID options.');
            } catch (InvalidConfigurationException $exception) {
                self::assertStringContainsString('GENID', $exception->getMessage());
            }
        }
        $publications = new ConfiguredPublications([
            'origin' => 'https://registrar.example',
            'endpoints' => ['genid' => ['enabled' => true, 'mode' => 'dynamic', 'provider' => 'unknown']],
        ], new Container());
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('well_known.service');
        $publications->createServiceResolver();
    }

    public function testNiRequiresExplicitHandlerOrDestination(): void
    {
        foreach ([
            ['mode' => 'dynamic'], ['mode' => 'redirect'], ['mode' => 'external', 'provider' => 'x'],
            ['mode' => 'static'], ['mode' => 'dynamic', 'location' => '/rdf'],
        ] as $settings) {
            try {
                (new Processor())->processConfiguration(new Configuration(), [[
                    'endpoints' => ['ni' => ['enabled' => true] + $settings],
                ]]);
                self::fail('Accepted invalid NI options.');
            } catch (InvalidConfigurationException $exception) {
                self::assertStringContainsString('NI', $exception->getMessage());
            }
        }
        $publications = new ConfiguredPublications([
            'origin' => 'https://registrar.example',
            'endpoints' => ['ni' => ['enabled' => true, 'mode' => 'dynamic', 'provider' => 'unknown']],
        ], new Container());
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('well_known.service');
        $publications->createServiceResolver();
    }

    public function testOhttpGatewayRequiresExplicitHandlerOrDestination(): void
    {
        foreach ([
            ['mode' => 'dynamic'], ['mode' => 'redirect'], ['mode' => 'external', 'provider' => 'x'],
            ['mode' => 'dynamic', 'provider' => '-----BEGIN PRIVATE KEY-----'],
            ['mode' => 'redirect', 'location' => '-----BEGIN PRIVATE KEY-----'],
            ['mode' => 'dynamic', 'provider' => 'app.ohttp', 'fields' => ['private_key' => 'secret']],
            ['mode' => 'static'], ['mode' => 'dynamic', 'location' => '/rdf'],
        ] as $settings) {
            try {
                (new Processor())->processConfiguration(new Configuration(), [[
                    'endpoints' => ['ohttp-gateway' => ['enabled' => true] + $settings],
                ]]);
                self::fail('Accepted invalid OHTTP-GATEWAY options.');
            } catch (InvalidConfigurationException $exception) {
                self::assertStringNotContainsString('PRIVATE KEY', $exception->getMessage());
                self::assertStringContainsString('OHTTP-GATEWAY', $exception->getMessage());
            }
        }
        $publications = new ConfiguredPublications([
            'origin' => 'https://registrar.example',
            'endpoints' => ['ohttp-gateway' => ['enabled' => true, 'mode' => 'dynamic', 'provider' => 'unknown']],
        ], new Container());
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('well_known.service');
        $publications->createServiceResolver();
    }

    public function testEstRequiresExplicitHandlerOrDestination(): void
    {
        foreach ([
            ['mode' => 'dynamic'], ['mode' => 'redirect'], ['mode' => 'external', 'provider' => 'x'],
            ['provider' => 'x', 'labels' => ['cacerts']], ['provider' => 'x', 'labels' => 'invalid'],
        ] as $settings) {
            try {
                (new Processor())->processConfiguration(new Configuration(), [[
                    'endpoints' => ['est' => ['enabled' => true] + $settings],
                ]]);
                self::fail('Accepted invalid EST options.');
            } catch (InvalidConfigurationException $exception) {
                self::assertStringContainsString('EST', $exception->getMessage());
            }
        }
        $publications = new ConfiguredPublications([
            'origin' => 'https://registrar.example',
            'endpoints' => ['est' => ['enabled' => true, 'mode' => 'dynamic', 'provider' => 'unknown']],
        ], new Container());
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('well_known.service');
        $publications->createServiceResolver();
    }

    public function testCmpRequiresExplicitHandlerOrDestination(): void
    {
        foreach ([
            ['mode' => 'dynamic'], ['mode' => 'redirect'], ['mode' => 'external', 'provider' => 'x'],
            ['provider' => 'x', 'profiles' => ['a/b']], ['provider' => 'x', 'profiles' => 'invalid'],
        ] as $settings) {
            try {
                (new Processor())->processConfiguration(new Configuration(), [[
                    'endpoints' => ['cmp' => ['enabled' => true] + $settings],
                ]]);
                self::fail('Accepted invalid CMP options.');
            } catch (InvalidConfigurationException $exception) {
                self::assertStringContainsString('CMP', $exception->getMessage());
            }
        }
        $publications = new ConfiguredPublications([
            'origin' => 'https://registrar.example',
            'endpoints' => ['cmp' => ['enabled' => true, 'mode' => 'dynamic', 'provider' => 'unknown']],
        ], new Container());
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('well_known.service');
        $publications->createServiceResolver();
    }

    public function testBrskiRequiresExplicitHandlerOrDestination(): void
    {
        foreach ([['mode' => 'dynamic'], ['mode' => 'redirect'], ['mode' => 'external', 'provider' => 'x']] as $settings) {
            try {
                (new Processor())->processConfiguration(new Configuration(), [[
                    'endpoints' => ['brski' => ['enabled' => true] + $settings],
                ]]);
                self::fail('Accepted invalid BRSKI options.');
            } catch (InvalidConfigurationException $exception) {
                self::assertStringContainsString('BRSKI', $exception->getMessage());
            }
        }
        $publications = new ConfiguredPublications([
            'origin' => 'https://registrar.example',
            'endpoints' => ['brski' => ['enabled' => true, 'mode' => 'dynamic', 'provider' => 'unknown']],
        ], new Container());
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('well_known.service');
        $publications->createServiceResolver();
    }

    public function testCoapIsExternalOnly(): void
    {
        $this->assertExternalOnly('coap', 'WebSocket');
    }

    public function testCoapEapIsExternalOnly(): void
    {
        $this->assertExternalOnly('coap-eap', 'external CoAP authenticator');
    }

    public function testMercureIsExternalOnly(): void
    {
        $this->assertExternalOnly('mercure', 'external hub');
    }

    public function testMasqueIsExternalOnly(): void
    {
        $this->assertExternalOnly('masque', 'external HTTP Datagram server');
    }

    public function testDotsIsExternalOnly(): void
    {
        $this->assertExternalOnly('dots', 'external CoAP signal channel');
    }

    public function testThreadIsExternalOnly(): void
    {
        $this->assertExternalOnly('thread', 'format is not validated');
    }

    public function testRdIsExternalOnly(): void
    {
        $this->assertExternalOnly('rd', 'excludes HTTP for simple registration');
    }

    public function testEdhocIsExternalOnly(): void
    {
        $this->assertExternalOnly('edhoc', 'external CoAP service');
    }

    public function testAshraeIsExternalOnly(): void
    {
        $processor = new Processor();
        $config = new Configuration();
        /** @var array{endpoints: array{ashrae: array{enabled: bool, mode: string}}} $defaults */
        $defaults = $processor->processConfiguration($config, [['endpoints' => ['ashrae' => []]]]);
        self::assertSame('external', $defaults['endpoints']['ashrae']['mode']);
        self::assertFalse($defaults['endpoints']['ashrae']['enabled']);
        foreach (['dynamic', 'static', 'redirect'] as $mode) {
            try {
                $processor->processConfiguration($config, [[
                    'endpoints' => ['ashrae' => ['enabled' => true, 'mode' => $mode]],
                ]]);
                self::fail('Accepted managed BACnet/WS discovery.');
            } catch (InvalidConfigurationException $exception) {
                self::assertStringContainsString('format is not validated', $exception->getMessage());
            }
        }
        foreach (['strict', 'development', 'testing'] as $profile) {
            $configured = new ConfiguredPublications([
                'origin' => 'http://localhost:8000',
                'validation_profile' => $profile,
                'endpoints' => ['ashrae' => ['enabled' => true, 'mode' => 'external']],
                'hosts' => ['other.example' => []],
            ], new Container());
            self::assertSame([], iterator_to_array($configured->httpRoutes()));
            self::assertNull($configured->createServiceResolver());
            self::assertSame([], $configured->staticPublications()['http://localhost:8000']['documents']->documents);
            $results = iterator_to_array($configured->assessments());
            self::assertCount(1, $results);
            self::assertSame('http://localhost:8000', $results[0][0]);
            self::assertSame('invalid', $results[0][1]->strictLocalChecks->value);
            self::assertSame($profile === 'strict' ? 'invalid' : 'accepted', $results[0][1]->publication->value);
        }
        $this->expectException(InvalidConfigurationException::class);
        $processor->processConfiguration($config, [[
            'endpoints' => ['ashrae' => ['enabled' => true, 'mode' => 'external', 'fields' => ['body' => 'invalid']]],
        ]]);
    }

    public function testRejectsMixedMatrixOptionsAndUnsupportedModes(): void
    {
        foreach ([
            'matrix/client' => ['mode' => 'dynamic', 'homeserver' => 'https://example.com', 'fields' => ['identity_server' => 'https://id.example.com']],
            'matrix/server' => ['mode' => 'dynamic', 'server' => 'example.com', 'fields' => []],
            'change-password' => ['mode' => 'static'],
            'webfinger' => ['mode' => 'redirect'],
            'related-website-set.json' => ['mode' => 'redirect'],
            'tpcd/grace-period.json' => ['mode' => 'redirect'],
            'typo' => ['mode' => 'dynamic'],
        ] as $id => $settings) {
            try {
                (new Processor())->processConfiguration(new Configuration(), [[
                    'endpoints' => [$id => ['enabled' => true] + $settings],
                ]]);
                self::fail('Accepted invalid configuration for ' . $id);
            } catch (InvalidConfigurationException $exception) {
                self::assertStringContainsString(
                    str_starts_with($id, 'matrix/') ? 'either fields or inline' : 'Unsupported publication mode',
                    $exception->getMessage(),
                );
            }
        }
    }

    public function testAppSpecificRequiresExplicitNames(): void
    {
        foreach ([
            ['mode' => 'dynamic'],
            ['mode' => 'dynamic', 'files' => ['a.b' => 'app.files', 'A.b' => 'other']],
            ['mode' => 'dynamic', 'files' => ['a..b' => 'app.files']],
            ['mode' => 'redirect', 'location' => 'https://other.example'],
            ['mode' => 'external', 'files' => ['a.b' => 'app.files']],
        ] as $settings) {
            try {
                (new Processor())->processConfiguration(new Configuration(), [[
                    'endpoints' => ['appspecific' => ['enabled' => true] + $settings],
                ]]);
                self::fail('Accepted invalid application settings.');
            } catch (InvalidConfigurationException $exception) {
                self::assertStringNotContainsString('app.files', $exception->getMessage());
            }
        }
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('well_known.service');
        (new ConfiguredPublications([
            'origin' => 'https://client.example',
            'endpoints' => ['appspecific' => ['enabled' => true, 'mode' => 'dynamic', 'files' => ['a.b' => 'missing']]],
        ], new Container()))->createServiceResolver();
    }

    public function testLocalApplicationFilesNeverPassStrictChecks(): void
    {
        foreach (['strict', 'testing', 'development'] as $profile) {
            $configured = new ConfiguredPublications([
                'origin' => 'http://localhost:8000',
                'validation_profile' => $profile,
                'endpoints' => ['appspecific' => [
                    'enabled' => true,
                    'mode' => 'redirect',
                    'files' => ['a.b' => 'https://other.example'],
                ]],
            ], new Container());
            $assessment = iterator_to_array($configured->assessments())[0][1];
            self::assertSame('invalid', $assessment->strictLocalChecks->value);
            self::assertSame($profile === 'strict' ? 'invalid' : 'accepted', $assessment->publication->value);
        }
    }

    public function testAcmeRequiresModeSpecificOptions(): void
    {
        foreach ([
            ['mode' => 'dynamic'],
            ['mode' => 'dynamic', 'provider' => 'app.store', 'fields' => ['token' => 'private-token']],
            ['mode' => 'redirect', 'route' => 'app.route'],
        ] as $settings) {
            try {
                (new Processor())->processConfiguration(new Configuration(), [[
                    'endpoints' => ['acme-challenge' => ['enabled' => true] + $settings],
                ]]);
                self::fail('Accepted invalid ACME settings.');
            } catch (InvalidConfigurationException $exception) {
                self::assertStringContainsString('ACME', $exception->getMessage());
                self::assertStringNotContainsString('private-token', $exception->getMessage());
            }
        }
    }

    public function testEmptyConfiguration(): void
    {
        $processor = new Processor();
        $configuration = new Configuration();

        $expected = ['validation_profile' => 'strict', 'endpoints' => [], 'hosts' => []];
        self::assertSame($expected, $processor->processConfiguration($configuration, []));
        self::assertSame($expected, $processor->processConfiguration($configuration, [[]]));
    }

    public function testRouteAuthoringOptionsUseTheBundleTreeModes(): void
    {
        $schema = AuthoringOptions::schema();
        self::assertSame([
            'acme-challenge' => ['provider'],
            'appspecific' => ['files'],
            'brski' => ['provider'],
            'cmp' => ['provider', 'profiles'],
            'est' => ['provider', 'labels'],
            'genid' => ['provider'],
            'pki-validation' => ['provider'],
            'ni' => ['provider'],
            'ohttp-gateway' => ['provider'],
            'hoba' => ['provider'],
            'looking-glass' => ['provider'],
            'idp-proxy' => ['provider', 'protocols'],
            'cyclic-trigger' => ['provider'],
            'stun-key' => ['provider'],
            'webfinger' => ['provider'],
            'matrix/client' => ['homeserver', 'identity_server'],
            'matrix/server' => ['server'],
        ], $schema['dynamicInlineOptions']);
        $processor = new Processor();
        $settings = ['mode' => 'dynamic', 'provider' => 'example.provider'];
        /** @var array{origin: string, endpoints: array<string, array{mode: string, enabled: bool, provider: string}>} $normalized */
        $normalized = $processor->processConfiguration(new Configuration(), [
            ['origin' => 'https://example.net', 'endpoints' => ['webfinger' => $settings]],
        ]);
        self::assertSame(false, $normalized['endpoints']['webfinger']['enabled']);
        self::assertSame('example.provider', $normalized['endpoints']['webfinger']['provider']);
        $publications = new ConfiguredPublications($normalized, new Container());
        self::assertSame([], iterator_to_array($publications->httpRoutes()));
    }

    public function testMatrixDynamicPublicationUsesTheConfiguredProfile(): void
    {
        $origin = 'http://matrix:8080';
        $config = [
            'origin' => $origin,
            'endpoints' => ['matrix/server' => [
                'enabled' => true,
                'mode' => 'dynamic',
                'server' => 'matrix:8448',
            ]],
        ];

        $preview = new ConfiguredPublications($config + ['validation_profile' => 'testing'], new Container());
        $resolver = $preview->createResolver();
        $path = '/.well-known/matrix/server';

        self::assertSame('{"m.server":"matrix:8448"}', $resolver->resolve(
            new EndpointContext($origin, 'GET', $path),
        )?->body);
        self::assertNull($resolver->resolve(new EndpointContext('https://matrix:8080', 'GET', $path)));

        $this->expectException(InvalidArgumentException::class);
        (new ConfiguredPublications($config, new Container()))->createResolver();
    }

    public function testEquivalentIpv6ScopesAreRejectedEvenWithoutHttpRoutes(): void
    {
        $publications = new ConfiguredPublications([
            'origin' => 'https://[2001:0DB8:0:0:0:0:0:1]',
            'hosts' => ['[2001:db8::1]:443' => []],
        ], new Container());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Duplicate publication origin.');
        $publications->staticPublications();
    }

    public function testUnknownOptionIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('enabled');

        (new Processor())->processConfiguration(new Configuration(), [['enabled' => true]]);
    }

    public function testScalarConfigurationIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('well_known');

        (new Processor())->processConfiguration(new Configuration(), ['invalid']);
    }

    public function testEndpointsDefaultToDisabled(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [['hosts' => [
            'first-site.example' => ['endpoints' => ['change-password' => ['mode' => 'redirect']]],
            'second-site.example' => ['endpoints' => ['gpc.json' => []]],
        ]]]);

        self::assertEquals([
            'validation_profile' => 'strict',
            'endpoints' => [],
            'hosts' => [
                'first-site.example' => [
                    'endpoints' => ['change-password' => ['mode' => 'redirect', 'enabled' => false, 'fields' => []]],
                ],
                'second-site.example' => [
                    'endpoints' => ['gpc.json' => ['enabled' => false, 'mode' => 'static', 'fields' => []]],
                ],
            ],
        ], $config);
    }

    public function testRouteAndLocationAreMutuallyExclusive(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('either route or location');

        (new Processor())->processConfiguration(new Configuration(), [['endpoints' => [
            'change-password' => ['mode' => 'redirect', 'route' => 'password', 'location' => '/password'],
        ]]]);
    }

    public function testUnknownOptionInsideHostEndpointIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('locaton');

        (new Processor())->processConfiguration(new Configuration(), [['hosts' => [
            'first-site.example' => ['endpoints' => [
                'change-password' => ['mode' => 'redirect', 'locaton' => '/password'],
            ]],
        ]]]);
    }

    private function assertExternalOnly(string $id, string $reason): void
    {
        $processor = new Processor();
        $config = new Configuration();
        /** @var array{endpoints: array<string, array{enabled: bool, mode: string}>} $defaults */
        $defaults = $processor->processConfiguration($config, [['endpoints' => [$id => []]]]);
        self::assertSame('external', $defaults['endpoints'][$id]['mode']);
        self::assertFalse($defaults['endpoints'][$id]['enabled']);
        foreach (['dynamic', 'static', 'redirect'] as $mode) {
            try {
                $processor->processConfiguration($config, [[
                    'endpoints' => [$id => ['enabled' => true, 'mode' => $mode]],
                ]]);
                self::fail('Accepted managed ' . $id);
            } catch (InvalidConfigurationException $exception) {
                self::assertStringContainsString($reason, $exception->getMessage());
            }
        }
        foreach (['strict', 'development', 'testing'] as $profile) {
            $configured = new ConfiguredPublications([
                'origin' => 'http://localhost:8000',
                'validation_profile' => $profile,
                'endpoints' => [$id => ['enabled' => true, 'mode' => 'external']],
                'hosts' => ['other.example' => []],
            ], new Container());
            self::assertSame([], iterator_to_array($configured->httpRoutes()));
            self::assertNull($configured->createServiceResolver());
            self::assertSame([], $configured->staticPublications()['http://localhost:8000']['documents']->documents);
            $results = iterator_to_array($configured->assessments());
            if ($id === 'masque' || $id === 'mercure') {
                self::assertCount($id === 'masque' ? 2 : 1, $results);
                if ($id === 'mercure') {
                    self::assertSame('/.well-known/mercure', $results[0][1]->path);
                } else {
                    self::assertSame('/.well-known/masque/udp/{target_host}/{target_port}/', $results[0][1]->path);
                    self::assertSame('/.well-known/masque/ip/{target}/{ipproto}/', $results[1][1]->path);
                }
                foreach ($results as [$host, $result]) {
                    self::assertSame('http://localhost:8000', $host);
                    self::assertSame('invalid', $result->strictLocalChecks->value);
                    self::assertSame($profile === 'strict' ? 'invalid' : 'accepted', $result->publication->value);
                }
                continue;
            }
            self::assertCount(1, $results);
            self::assertSame('http://localhost:8000', $results[0][0]);
            self::assertSame('accepted', $results[0][1]->strictLocalChecks->value);
            self::assertSame('accepted', $results[0][1]->publication->value);
        }
        $this->expectException(InvalidConfigurationException::class);
        $processor->processConfiguration($config, [[
            'endpoints' => [$id => ['enabled' => true, 'mode' => 'external', 'fields' => ['body' => 'invalid']]],
        ]]);
    }
}
