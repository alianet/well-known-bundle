<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests;

use Alianet\WellKnown\Capability\PublicationMode;
use Alianet\WellKnown\Capability\ResourceCatalog;
use Alianet\WellKnown\Document\ValidationProfile;
use Alianet\WellKnown\Http\EndpointContext;
use Alianet\WellKnown\Publication\AssessmentStatus;
use Alianet\WellKnown\StaticPublishing\PublicationPlan;
use Alianet\WellKnownBundle\Configuration\ConfiguredPublications;
use Alianet\WellKnownBundle\DependencyInjection\Configuration;
use Alianet\WellKnownBundle\Tests\Fixtures\ApplicationStore;
use Alianet\WellKnownBundle\Tests\Fixtures\ChallengeStore;
use Alianet\WellKnownBundle\Tests\Fixtures\CmpApplication;
use Alianet\WellKnownBundle\Tests\Fixtures\EstApplication;
use Alianet\WellKnownBundle\Tests\Fixtures\GenidApplication;
use Alianet\WellKnownBundle\Tests\Fixtures\HobaApplication;
use Alianet\WellKnownBundle\Tests\Fixtures\IdpApplication;
use Alianet\WellKnownBundle\Tests\Fixtures\LookingGlassApplication;
use Alianet\WellKnownBundle\Tests\Fixtures\NiApplication;
use Alianet\WellKnownBundle\Tests\Fixtures\OhttpApplication;
use Alianet\WellKnownBundle\Tests\Fixtures\Onboarding;
use Alianet\WellKnownBundle\Tests\Fixtures\PkiApplication;
use Alianet\WellKnownBundle\Tests\Fixtures\ProfileProvider;
use Alianet\WellKnownBundle\Tests\Fixtures\TriggerApplication;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Yaml\Yaml;

final class ResourceCatalogTest extends TestCase
{
    public function testGnapAsRsParity(): void
    {
        $id = 'gnap-as-rs';
        if (ResourceCatalog::get($id) === null) {
            self::markTestSkipped('Requires Core with GNAP discovery support.');
        }
        [$origin, $settings] = self::example($id);
        $context = new EndpointContext($origin, 'GET', '/.well-known/' . $id);
        self::assertNull(self::configure($origin, $id, $settings)->createResolver()->resolve($context));
        $settings['enabled'] = true;
        $documents = self::configure($origin, $id, $settings)->staticPublications()[$origin]['documents'];
        $file = PublicationPlan::fromConfiguration($documents, $origin)->files['.well-known/' . $id];
        $settings['mode'] = 'dynamic';
        $resolver = self::configure($origin, $id, $settings)->createResolver();
        $response = $resolver->resolve($context);
        self::assertNotNull($response);
        self::assertSame($file->body, $response->body);
    }

    public function testPrivateTokenIssuerDirectoryParity(): void
    {
        $id = 'private-token-issuer-directory';
        if (ResourceCatalog::get($id) === null) {
            self::markTestSkipped('Requires Core with Privacy Pass directory support.');
        }
        [$origin, $settings] = self::example($id);
        $context = new EndpointContext($origin, 'GET', '/.well-known/' . $id);
        self::assertNull(self::configure($origin, $id, $settings)->createResolver()->resolve($context));
        $settings['enabled'] = true;
        $documents = self::configure($origin, $id, $settings)->staticPublications()[$origin]['documents'];
        $file = PublicationPlan::fromConfiguration($documents, $origin)->files['.well-known/' . $id];
        $settings['mode'] = 'dynamic';
        $resolver = self::configure($origin, $id, $settings)->createResolver();
        $response = $resolver->resolve($context);
        self::assertNotNull($response);
        self::assertSame($file->body, $response->body);
    }

    public function testSsfTenantRoute(): void
    {
        $id = 'ssf-configuration';
        if (ResourceCatalog::get($id) === null) {
            self::markTestSkipped('Requires Core with SSF discovery.');
        }
        [$origin, $settings] = self::example($id);
        $disabled = self::configure($origin, $id, $settings);
        self::assertNull($disabled->createResolver()->resolve(new EndpointContext($origin, 'GET', '/.well-known/ssf-configuration')));
        self::assertIsArray($settings['fields']);
        $settings['fields']['issuer'] = $origin . '/Tenant/';
        $settings['enabled'] = true;
        $settings['mode'] = 'dynamic';
        $publication = self::configure($origin, $id, $settings);
        $path = '/.well-known/ssf-configuration/Tenant';
        self::assertSame([['origin' => $origin, 'path' => $path]], iterator_to_array($publication->httpRoutes()));
        $resolver = $publication->createResolver();
        $get = $resolver->resolve(new EndpointContext($origin, 'GET', $path));
        self::assertNotNull($get);
        self::assertJsonStringEqualsJsonString(json_encode($settings['fields'], \JSON_THROW_ON_ERROR), $get->body);
        self::assertNull($resolver->resolve(new EndpointContext($origin, 'GET', '/Tenant/.well-known/ssf-configuration')));
        self::assertNull($resolver->resolve(new EndpointContext('https://other.example', 'GET', $path)));
    }

    public function testNfvOAuthTenantRoute(): void
    {
        $id = 'nfv-oauth-server-configuration';
        if (ResourceCatalog::get($id) === null) {
            self::markTestSkipped('Requires Core with NFV discovery.');
        }
        [$origin, $settings] = self::example($id);
        self::assertIsArray($settings['fields']);
        $settings['fields']['issuer'] = $origin . '/Tenant/';
        $settings['enabled'] = true;
        $settings['mode'] = 'dynamic';
        $publication = self::configure($origin, $id, $settings);
        $path = '/.well-known/nfv-oauth-server-configuration/Tenant';
        self::assertSame([['origin' => $origin, 'path' => $path]], iterator_to_array($publication->httpRoutes()));
        $resolver = $publication->createResolver();
        $get = $resolver->resolve(new EndpointContext($origin, 'GET', $path));
        self::assertNotNull($get);
        self::assertJsonStringEqualsJsonString(json_encode($settings['fields'], \JSON_THROW_ON_ERROR), $get->body);
        self::assertNull($resolver->resolve(new EndpointContext($origin, 'GET', '/Tenant/.well-known/nfv-oauth-server-configuration')));
        self::assertNull($resolver->resolve(new EndpointContext('https://other.example', 'GET', $path)));
    }

    public function testUma2TenantRoute(): void
    {
        $id = 'uma2-configuration';
        if (ResourceCatalog::get($id) === null) {
            self::markTestSkipped('Requires Core with UMA discovery.');
        }
        [$origin, $settings] = self::example($id);
        self::assertIsArray($settings['fields']);
        $settings['fields']['issuer'] = $origin . '/Tenant/';
        $settings['enabled'] = true;
        $settings['mode'] = 'dynamic';
        $publication = self::configure($origin, $id, $settings);
        $path = '/Tenant/.well-known/uma2-configuration';
        self::assertSame([['origin' => $origin, 'path' => $path]], iterator_to_array($publication->httpRoutes()));
        $resolver = $publication->createResolver();
        $get = $resolver->resolve(new EndpointContext($origin, 'GET', $path));
        self::assertNotNull($get);
        self::assertJsonStringEqualsJsonString(json_encode($settings['fields'], \JSON_THROW_ON_ERROR), $get->body);
        self::assertNull($resolver->resolve(new EndpointContext($origin, 'GET', '/.well-known/uma2-configuration/Tenant')));
        self::assertNull($resolver->resolve(new EndpointContext('https://other.example', 'GET', $path)));
    }

    public function testJwtVcTenantRoute(): void
    {
        $id = 'jwt-vc-issuer';
        if (ResourceCatalog::get($id) === null) {
            self::markTestSkipped('Requires Core with JWT VC issuer metadata.');
        }
        $origin = 'https://example.com';
        $fields = ['issuer' => $origin . '/tenant/', 'jwks_uri' => $origin . '/keys'];
        $settings = ['enabled' => true, 'mode' => 'dynamic', 'fields' => $fields];
        $publication = self::configure($origin, $id, $settings);
        $path = '/.well-known/jwt-vc-issuer/tenant';
        self::assertSame([['origin' => $origin, 'path' => $path]], iterator_to_array($publication->httpRoutes()));
        $resolver = $publication->createResolver();
        $get = $resolver->resolve(new EndpointContext($origin, 'GET', $path));
        self::assertNotNull($get);
        self::assertSame($fields, json_decode($get->body, true, flags: \JSON_THROW_ON_ERROR));
        self::assertNull($resolver->resolve(new EndpointContext($origin, 'GET', $path . '/')));
    }

    public function testUnsupportedManagedModesAreRejected(): void
    {
        foreach (ResourceCatalog::all() as $resource) {
            foreach (PublicationMode::cases() as $mode) {
                if ($mode === PublicationMode::External || \in_array($mode, $resource->publicationModes(), true)) {
                    continue;
                }

                try {
                    self::configure('https://example.com', $resource->id, ['enabled' => true, 'mode' => $mode->value]);
                    self::fail('Accepted ' . $mode->value . ' for ' . $resource->id);
                } catch (InvalidConfigurationException $exception) {
                    self::assertStringContainsString('Unsupported publication mode', $exception->getMessage());
                }
            }
        }
    }

    public function testGuideExamplesInEveryManagedMode(): void
    {
        $count = 0;
        foreach (ResourceCatalog::all() as $resource) {
            $id = $resource->id;
            $external = self::configure('https://example.com', $id, ['enabled' => true, 'mode' => 'external']);
            self::assertSame([], iterator_to_array($external->httpRoutes()));
            self::assertSame([], $external->staticPublications()['https://example.com']['documents']->documents);
            if ($id === 'cyclic-trigger' || $id === 'dots') {
                $results = iterator_to_array($external->assessments());
                self::assertCount(1, $results);
                self::assertSame(PublicationMode::External, $results[0][1]->mode);
                $expected = $id === 'dots' ? '/.well-known/dots/{operation}' : '/.well-known/cyclic-trigger/go';
                self::assertSame($expected, $results[0][1]->path);
            }
            if ($resource->publicationModes() === []) {
                continue;
            }

            ++$count;
            [$origin, $settings] = self::example($id);
            self::assertFalse($settings['enabled']);
            $settings['enabled'] = true;
            foreach (ValidationProfile::cases() as $profile) {
                $body = null;
                foreach ($resource->publicationModes() as $mode) {
                    $settings['mode'] = $mode->value;
                    $options = \in_array($id, ['acme-challenge', 'brski', 'cmp', 'est', 'genid', 'pki-validation', 'ni', 'ohttp-gateway', 'idp-proxy'], true) && $mode === PublicationMode::Redirect
                        ? ['enabled' => true, 'mode' => 'redirect', 'location' => 'https://validation.example']
                        : $settings;
                    if ($id === 'appspecific' && $mode === PublicationMode::Redirect) {
                        $options['files'] = ['com.example.info.json' => 'https://validation.example'];
                    }
                    if (\in_array($id, ['hoba', 'looking-glass'], true) && $mode === PublicationMode::Redirect) {
                        $options = ['enabled' => true, 'mode' => 'redirect', 'location' => '/auth'];
                    }
                    $publications = self::configure($origin, $id, $options, $profile);
                    $assessments = iterator_to_array($publications->assessments());
                    if ($id === 'cyclic-trigger' || $id === 'ohttp-gateway' || $id === 'stun-key') {
                        self::assertCount(1, $assessments);
                        self::assertSame(AssessmentStatus::Accepted, $assessments[0][1]->publication);
                        self::assertCount(1, iterator_to_array($publications->httpRoutes()));
                        self::assertSame([], $publications->staticPublications()[$origin]['documents']->documents);
                        continue;
                    }
                    if (\in_array($id, ['brski', 'cmp', 'est', 'hoba', 'looking-glass'], true)) {
                        $countPaths = $mode === PublicationMode::Redirect ? 1 : 12;
                        if ($id === 'cmp') {
                            $countPaths = $mode === PublicationMode::Redirect ? 11 : 22;
                        }
                        if ($id === 'est') {
                            $countPaths = $mode === PublicationMode::Redirect ? 4 : 8;
                        }
                        if ($id === 'hoba') {
                            $countPaths = 3;
                        }
                        if ($id === 'looking-glass') {
                            $countPaths = 11;
                        }
                        self::assertCount($countPaths, $assessments);
                        self::assertCount($countPaths, iterator_to_array($publications->httpRoutes()));
                        foreach ($assessments as [, $assessment]) {
                            self::assertSame(AssessmentStatus::Accepted, $assessment->publication);
                        }
                        self::assertSame([], $publications->staticPublications()[$origin]['documents']->documents);
                        continue;
                    }
                    self::assertCount(1, $assessments, $id);
                    self::assertSame(AssessmentStatus::Accepted, $assessments[0][1]->publication, $id);
                    $documents = $publications->staticPublications()[$origin]['documents'];
                    $routes = iterator_to_array($publications->httpRoutes());
                    if ($mode === PublicationMode::Static) {
                        self::assertSame([], $routes);
                        $plan = PublicationPlan::fromConfiguration($documents, $origin, profile: $profile);
                        $body = $plan->files[substr($resource->basePath, 1)]->body;
                        self::assertNotSame('', $body);
                        continue;
                    }

                    self::assertSame([], $documents->documents);
                    $path = $resource->basePath;
                    if ($id === 'idp-proxy') {
                        $path = str_replace('{protocol}', 'default', $path);
                        self::assertSame([['origin' => $origin . ':443', 'path' => $path]], $routes);
                        $resolver = $publications->createServiceResolver();
                        self::assertNotNull($resolver);
                    } elseif (\in_array($id, ['genid', 'ni', 'pki-validation'], true)) {
                        self::assertSame([['origin' => $origin . ':443', 'path' => $path]], $routes);
                        $path = str_replace(['{filename}', '{id}', '{algorithm}', '{digest}'], ['ca.txt', 'node', 'sha-256-32', 'f4OxZQ'], $path);
                        $resolver = $publications->createServiceResolver();
                        self::assertNotNull($resolver);
                    } elseif ($id === 'appspecific') {
                        $path = str_replace('{name}', 'com.example.info.json', $path);
                        self::assertSame([['origin' => $origin . ':443', 'path' => $path]], $routes);
                        $resolver = $publications->createServiceResolver();
                        self::assertNotNull($resolver);
                    } elseif ($id === 'acme-challenge') {
                        self::assertSame([['origin' => 'http://example.org:80', 'path' => $path]], $routes);
                        $resolver = $publications->createServiceResolver();
                        self::assertNotNull($resolver);
                        $path = str_replace('{token}', ChallengeStore::TOKEN, $path);
                    } else {
                        $resolver = $publications->createResolver();
                        self::assertSame([['origin' => $origin, 'path' => $path]], $routes);
                    }
                    $query = $id === 'webfinger' ? 'resource=acct%3Aalice%40accounts.example.com' : '';
                    $get = $resolver->resolve(new EndpointContext($origin, 'GET', $path, $query));
                    self::assertNotNull($get);
                    if ($mode === PublicationMode::Redirect) {
                        $expected = \in_array($id, ['acme-challenge', 'appspecific'], true)
                            ? 'https://validation.example' . $path : ($settings['location'] ?? null);
                        if ($id === 'idp-proxy') {
                            $expected = 'https://validation.example';
                        }
                        if ($id === 'pki-validation') {
                            $expected = 'https://validation.example/ca.txt';
                        } elseif ($id === 'genid') {
                            $expected = 'https://validation.example/node';
                        } elseif ($id === 'ni') {
                            $expected = 'https://validation.example/sha-256-32/f4OxZQ';
                        }
                        self::assertSame([$expected], $get->headers['Location']);
                    } else {
                        self::assertSame(200, $get->statusCode, $id);
                    }
                    if ($body !== null) {
                        self::assertSame($body, $get->body, $id);
                    }
                    $head = $resolver->resolve(new EndpointContext($origin, 'HEAD', $path, $query));
                    self::assertSame($get->statusCode, $head?->statusCode);
                    self::assertSame('', $head->body);
                    self::assertSame(405, $resolver->resolve(new EndpointContext($origin, 'POST', $path))?->statusCode);
                    self::assertNull($resolver->resolve(new EndpointContext('https://other.example', 'GET', $path)));
                }
            }
        }

        $expected = match (true) {
            ResourceCatalog::get('gnap-as-rs') !== null => 65,
            ResourceCatalog::get('nfv-oauth-server-configuration') !== null => 64,
            ResourceCatalog::get('private-token-issuer-directory') !== null => 63,
            ResourceCatalog::get('openid-federation') !== null => 62,
            ResourceCatalog::get('did-configuration.json') !== null => 61,
            ResourceCatalog::get('ssf-configuration') !== null => 60,
            ResourceCatalog::get('uma2-configuration') !== null => 59,
            ResourceCatalog::get('jwt-vc-issuer') !== null => 58,
            default => 57,
        };
        self::assertSame($expected, $count);
    }

    /** @return array{string, array<string, mixed>} */
    private static function example(string $id): array
    {
        $guide = __DIR__ . '/../docs/standards/' . match (ResourceCatalog::get($id)?->registrationSuffix) {
            'tpcd' => 'tpcd',
            'tor-relay' => 'tor-relay',
            default => str_replace('/', '-', $id),
        } . '.md';
        $contents = (string) file_get_contents($guide);
        if (preg_match('/```yaml\n(.*?)```/s', $contents, $matches) !== 1) {
            self::fail('Missing YAML example for ' . $id);
        }
        /** @var array{well_known: array{origin: string, endpoints: array<string, array<string, mixed>>}} $example */
        $example = Yaml::parse($matches[1]);
        $settings = $example['well_known']['endpoints'][$id];
        if ($id === 'dnt-policy.txt') {
            $settings['fields'] = ['content' => file_get_contents(__DIR__ . '/Fixtures/dnt-policy-1.0.txt')];
        }
        if ($id === 'security.txt' || $id === 'probing.txt') {
            self::assertIsArray($settings['fields']);
            $settings['fields']['expires'] = (new DateTimeImmutable('+30 days'))->format(\DATE_ATOM);
        }

        return [$example['well_known']['origin'], $settings];
    }

    /** @param array<string, mixed> $settings */
    private static function configure(
        string $origin,
        string $id,
        array $settings,
        ValidationProfile $profile = ValidationProfile::Strict,
    ): ConfiguredPublications {
        /** @var array{origin: string, validation_profile: string, endpoints: array<string, array{mode: string, enabled: bool}>} $config */
        $config = (new Processor())->processConfiguration(new Configuration(), [[
            'origin' => $origin,
            'validation_profile' => $profile->value,
            'endpoints' => [$id => $settings],
        ]]);
        $container = new Container();
        $container->set('app.accounts.webfinger', new ProfileProvider('https://accounts.example.com/alice'));

        $container->set('App\Onboarding', new Onboarding());
        $container->set('app.cmp', new CmpApplication());
        $container->set('app.est', new EstApplication());
        $container->set('app.genid', new GenidApplication());
        $container->set('app.pki', new PkiApplication());
        $container->set('app.ohttp', new OhttpApplication());
        $container->set('app.ni', new NiApplication());
        $container->set('app.hoba', new HobaApplication());
        $container->set('app.lg', new LookingGlassApplication());
        $container->set('app.idp', new IdpApplication());
        $container->set('app.stun', new Fixtures\StunApplication(new \Symfony\Component\HttpFoundation\RequestStack()));
        $container->set('app.trigger', new TriggerApplication());
        $container->set('app.files', new ApplicationStore());
        $container->set('app.acme', new ChallengeStore());

        return new ConfiguredPublications($config, $container, services: $container);
    }
}
