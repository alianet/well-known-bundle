<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Configuration;

use Alianet\WellKnown\Capability\PublicationMode;
use Alianet\WellKnown\Capability\ResourceCatalog;
use Alianet\WellKnown\Document\Configuration;
use Alianet\WellKnown\Document\Document;
use Alianet\WellKnown\Document\Severity;
use Alianet\WellKnown\Document\Standard;
use Alianet\WellKnown\Document\ValidationProfile;
use Alianet\WellKnown\Http\AcmeChallenge;
use Alianet\WellKnown\Http\AcmeChallengeStore;
use Alianet\WellKnown\Http\AppSpecific;
use Alianet\WellKnown\Http\AppSpecificStore;
use Alianet\WellKnown\Http\Ashrae;
use Alianet\WellKnown\Http\Brski;
use Alianet\WellKnown\Http\BrskiHandler;
use Alianet\WellKnown\Http\Cmp;
use Alianet\WellKnown\Http\CmpHandler;
use Alianet\WellKnown\Http\Coap;
use Alianet\WellKnown\Http\CoapEap;
use Alianet\WellKnown\Http\CyclicTrigger;
use Alianet\WellKnown\Http\CyclicTriggerHandler;
use Alianet\WellKnown\Http\Dots;
use Alianet\WellKnown\Http\Edhoc;
use Alianet\WellKnown\Http\Endpoint;
use Alianet\WellKnown\Http\EndpointResolver;
use Alianet\WellKnown\Http\Est;
use Alianet\WellKnown\Http\EstHandler;
use Alianet\WellKnown\Http\Genid;
use Alianet\WellKnown\Http\GenidHandler;
use Alianet\WellKnown\Http\Hoba;
use Alianet\WellKnown\Http\HobaHandler;
use Alianet\WellKnown\Http\IdpProxy;
use Alianet\WellKnown\Http\IdpProxyHandler;
use Alianet\WellKnown\Http\LookingGlass;
use Alianet\WellKnown\Http\LookingGlassHandler;
use Alianet\WellKnown\Http\Masque;
use Alianet\WellKnown\Http\Mercure;
use Alianet\WellKnown\Http\Ni;
use Alianet\WellKnown\Http\NiHandler;
use Alianet\WellKnown\Http\OhttpGateway;
use Alianet\WellKnown\Http\OhttpGatewayHandler;
use Alianet\WellKnown\Http\Origin;
use Alianet\WellKnown\Http\PkiValidation;
use Alianet\WellKnown\Http\PkiValidationHandler;
use Alianet\WellKnown\Http\Rd;
use Alianet\WellKnown\Http\Route;
use Alianet\WellKnown\Http\ServicePath;
use Alianet\WellKnown\Http\ServiceProvider;
use Alianet\WellKnown\Http\ServiceResolver;
use Alianet\WellKnown\Http\StunKey;
use Alianet\WellKnown\Http\StunKeyHandler;
use Alianet\WellKnown\Http\Thread;
use Alianet\WellKnown\Http\WebFingerProvider;
use Alianet\WellKnown\Publication\AssessmentStatus;
use Alianet\WellKnown\Publication\PublicationAssessment;
use Alianet\WellKnown\Publication\PublicationAssessor;
use DateTimeImmutable;
use InvalidArgumentException;
use Psr\Container\ContainerInterface;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouterInterface;

/**
 * @phpstan-type Settings array{
 *     enabled: bool,
 *     mode: string,
 *     profiles?: list<string>,
 *     labels?: list<string>,
 *     protocols?: list<string>,
 *     files?: array<string, string>,
 *     fields?: array<array-key, mixed>,
 *     route?: string,
 *     location?: string,
 *     provider?: string,
 *     homeserver?: string,
 *     identity_server?: string,
 *     server?: string
 * }
 * @phpstan-type Scope array{services?: list<string>, output_directory?: string, state_directory?: string, endpoints?: array<string, Settings>}
 * @phpstan-type Config array{
 *     origin?: string,
 *     services?: list<string>,
 *     validation_profile?: string,
 *     output_directory?: string,
 *     state_directory?: string,
 *     endpoints?: array<string, Settings>,
 *     hosts?: array<string, Scope>
 * }
 */
final readonly class ConfiguredPublications
{
    private const array SERVICE_IDS = ['acme-challenge', 'appspecific', 'brski', 'cmp', 'est', 'genid', 'pki-validation', 'ni', 'ohttp-gateway', 'hoba', 'idp-proxy', 'looking-glass', 'cyclic-trigger', 'stun-key'];

    /** @param Config $config */
    public function __construct(
        private array $config,
        private ContainerInterface $providers,
        private ?RouterInterface $router = null,
        private ?ContainerInterface $services = null,
    ) {}

    public function validationProfile(): ValidationProfile
    {
        return ValidationProfile::from($this->config['validation_profile'] ?? ValidationProfile::Strict->value);
    }

    /**
     * @return array<string, array{documents: Configuration, output_directory: ?string}> Indexed by configured origin.
     */
    public function staticPublications(): array
    {
        $publications = [];
        foreach ($this->scopes() as $origin => $scope) {
            $documents = Configuration::fromArray(['endpoints' => $this->staticEndpoints($scope)]);
            $directory = $scope['output_directory'] ?? null;
            if ($directory === '') {
                throw new InvalidArgumentException('Expected a non-empty output directory.');
            }

            $publications[$origin] = [
                'documents' => $documents,
                'output_directory' => $directory,
            ];
        }

        return $publications;
    }

    /** @return iterable<array{origin: string, id: string, mode: string, enabled: bool}> */
    public function endpointSettings(): iterable
    {
        foreach ($this->scopes() as $origin => $scope) {
            foreach ($scope['endpoints'] ?? [] as $id => $settings) {
                yield [
                    'origin' => $origin,
                    'id' => $id,
                    'mode' => $settings['mode'],
                    'enabled' => $settings['enabled'],
                ];
            }
        }
    }

    /** @return array<string, string> */
    public function stateDirectories(): array
    {
        $directories = [];
        foreach ($this->scopes() as $origin => $scope) {
            if (!isset($scope['state_directory'])) {
                continue;
            }
            $directories[$origin] = $scope['state_directory'];
        }

        return $directories;
    }

    /** @return iterable<array{string, PublicationAssessment}> */
    public function assessments(?DateTimeImmutable $now = null): iterable
    {
        $now ??= new DateTimeImmutable();
        $profile = $this->validationProfile();
        foreach ($this->staticPublications() as $origin => $publication) {
            foreach ($publication['documents']->documents as $document) {
                yield [$origin, PublicationAssessor::document($document, $origin, PublicationMode::Static, $profile, $now)];
            }
        }

        foreach ($this->configuredServices() as [$origin, $settings, $service]) {
            yield [$origin, $this->assessService($origin, $settings['mode'], $service->definition()->path, $profile)];
        }

        foreach ($this->externalServices() as [$origin, $path]) {
            yield [$origin, $this->assessService($origin, 'external', $path, $profile)];
        }

        foreach ($this->httpSettings() as [$origin, $id, $settings]) {
            yield [$origin, $this->assessHttp($origin, $id, $settings, $profile, $now)];
        }
    }

    public function createServiceResolver(): ?ServiceResolver
    {
        $hosts = [];
        foreach ($this->scopes() as $origin => $scope) {
            foreach ($scope['services'] ?? [] as $id) {
                $provider = $this->taggedService($id);
                if (!$provider instanceof ServiceProvider) {
                    throw new InvalidArgumentException('Expected a tagged well-known service.');
                }
                $hosts[$origin][] = $provider;
            }
        }

        foreach ($this->configuredServices() as [$origin, , $service]) {
            $hosts[$origin][] = $service;
        }

        return $hosts === [] ? null : new ServiceResolver($hosts, $this->validationProfile());
    }

    public function createResolver(): EndpointResolver
    {
        $hosts = [];
        foreach ($this->httpSettings() as [$origin, $id, $settings]) {
            $hosts[$origin][] = match ($settings['mode']) {
                'redirect' => $this->redirect($id, $settings, $origin),
                'dynamic' => $this->dynamic($id, $settings, $origin),
                default => throw new InvalidArgumentException('Unknown publication mode.'),
            };
        }

        return new EndpointResolver($hosts);
    }

    /** @return iterable<array{origin: string, path: string}> */
    public function httpRoutes(): iterable
    {
        yield from $this->createServiceResolver()?->routes() ?? [];
        foreach ($this->httpSettings() as [$origin, $id, $settings]) {
            $route = Route::tryFrom($id) ?? throw new InvalidArgumentException('Unknown HTTP endpoint.');
            $path = match ($settings['mode']) {
                'redirect' => $this->redirectPath($route),
                'dynamic' => $this->dynamicPath($route, $id, $settings, $origin),
                default => throw new InvalidArgumentException('Unknown publication mode.'),
            };

            yield ['origin' => $origin, 'path' => $path];
        }
    }

    /** @return iterable<array{string, ServicePath}> */
    private function externalServices(): iterable
    {
        foreach ($this->endpointSettings() as $endpoint) {
            if (!$endpoint['enabled'] || $endpoint['mode'] !== 'external') {
                continue;
            }
            $origin = $endpoint['origin'];
            $paths = self::externalPaths($endpoint['id']);
            foreach ($paths as $path) {
                yield [$origin, $path];
            }
        }
    }

    /** @return list<ServicePath> */
    private static function externalPaths(string $id): array
    {
        $service = [
            'brski' => Brski::class,
            'cmp' => Cmp::class,
            'est' => Est::class,
            'hoba' => Hoba::class,
            'idp-proxy' => IdpProxy::class,
            'looking-glass' => LookingGlass::class,
            'masque' => Masque::class,
            'mercure' => Mercure::class,
            'ohttp-gateway' => OhttpGateway::class,
            'stun-key' => StunKey::class,
        ][$id] ?? null;
        if ($service !== null && class_exists($service)) {
            return $service::paths();
        }

        $single = [
            'ashrae' => Ashrae::class,
            'coap' => Coap::class,
            'coap-eap' => CoapEap::class,
            'cyclic-trigger' => CyclicTrigger::class,
            'dots' => Dots::class,
            'edhoc' => Edhoc::class,
            'rd' => Rd::class,
            'thread' => Thread::class,
            'genid' => Genid::class,
            'pki-validation' => PkiValidation::class,
            'ni' => Ni::class,
        ][$id] ?? null;

        return $single !== null && class_exists($single) ? [$single::path()] : [];
    }

    private function assessService(
        string $origin,
        string $mode,
        ServicePath $path,
        ValidationProfile $profile,
    ): PublicationAssessment {
        $issue = ResourceCatalog::get($path->suffix)?->publicationOriginIssue(Origin::fromString($origin), $profile);
        $accepted = $issue?->severity === Severity::Error ? AssessmentStatus::Invalid : AssessmentStatus::Accepted;
        return new PublicationAssessment(
            $path->suffix,
            PublicationMode::from($mode),
            $profile,
            AssessmentStatus::NotEvaluated,
            $accepted,
            $accepted,
            $issue === null ? AssessmentStatus::Accepted : AssessmentStatus::Invalid,
            $issue === null ? [] : [$issue],
            $path->template,
        );
    }

    private function taggedService(string $id): mixed
    {
        return $this->services?->has($id) === true ? $this->services->get($id) : null;
    }

    /** @return iterable<array{string, Settings, ServiceProvider}> */
    private function configuredServices(): iterable
    {
        foreach ($this->scopes() as $origin => $scope) {
            foreach (self::SERVICE_IDS as $id) {
                $settings = $scope['endpoints'][$id] ?? null;
                if ($settings === null || !$settings['enabled'] || $settings['mode'] === 'external') {
                    continue;
                }
                foreach ($this->providersFor($origin, $id, $settings) as $provider) {
                    yield [$origin, $settings, $provider];
                }
            }
        }
    }

    /**
     * @param Settings $settings
     * @return iterable<ServiceProvider>
     */
    private function providersFor(string $origin, string $id, array $settings): iterable
    {
        return match ($id) {
            'est' => $this->est($origin, $settings),
            'cmp' => $this->cmp($origin, $settings),
            'brski' => $this->brski($origin, $settings),
            'acme-challenge' => [$this->acme($origin, $settings)],
            'appspecific' => $this->applicationFiles($origin, $settings),
            default => $this->lookupProviders($id, $settings),
        };
    }

    /**
     * @param Settings $settings
     * @return list<ServiceProvider>
     */
    private function lookupProviders(string $id, array $settings): array
    {
        return match ($id) {
            'ohttp-gateway' => [$this->ohttpGateway($settings)],
            'stun-key' => [$this->stunKey($settings)],
            'pki-validation' => [$this->pkiValidation($settings)],
            default => $this->handlerProviders($id, $settings),
        };
    }

    /**
     * @param Settings $settings
     * @return list<ServiceProvider>
     */
    private function handlerProviders(string $id, array $settings): array
    {
        return match ($id) {
            'cyclic-trigger' => [$this->cyclicTrigger($settings)],
            'genid' => [$this->genid($settings)],
            'ni' => [$this->ni($settings)],
            'hoba' => $this->hoba($settings),
            'idp-proxy' => $this->idpProxy($settings),
            'looking-glass' => $this->lookingGlass($settings),
            default => throw new InvalidArgumentException('Unsupported service handler.'),
        };
    }

    /**
     * @param Settings $settings
     * @return iterable<AppSpecific>
     */
    private function applicationFiles(string $origin, array $settings): iterable
    {
        foreach ($settings['files'] ?? [] as $name => $target) {
            yield $this->applicationFile($origin, $settings['mode'], $name, $target);
        }
    }

    /** @param Settings $settings */
    private function stunKey(array $settings): StunKey
    {
        $handler = $this->taggedService($settings['provider'] ?? '');
        if (!$handler instanceof StunKeyHandler) {
            throw new InvalidArgumentException('Expected a STUN key handler tagged well_known.service.');
        }

        return new StunKey($handler);
    }

    /** @param Settings $settings */
    private function cyclicTrigger(array $settings): CyclicTrigger
    {
        $handler = $this->taggedService($settings['provider'] ?? '');
        if (!$handler instanceof CyclicTriggerHandler) {
            throw new InvalidArgumentException('Expected a cyclic trigger handler tagged well_known.service.');
        }

        return new CyclicTrigger($handler);
    }

    /**
     * @param Settings $settings
     * @return list<Est>
     */
    private function est(string $origin, array $settings): array
    {
        if ($settings['mode'] === 'redirect') {
            return Est::redirects($origin, $settings['location'] ?? '', $settings['labels'] ?? []);
        }
        $handler = $this->taggedService($settings['provider'] ?? '');
        if (!$handler instanceof EstHandler) {
            throw new InvalidArgumentException('Expected an EST handler tagged well_known.service.');
        }

        return Est::providers($handler, $settings['labels'] ?? []);
    }

    /**
     * @param Settings $settings
     * @return list<Cmp>
     */
    private function cmp(string $origin, array $settings): array
    {
        if ($settings['mode'] === 'redirect') {
            return Cmp::redirects($origin, $settings['location'] ?? '', $settings['profiles'] ?? []);
        }
        $handler = $this->taggedService($settings['provider'] ?? '');
        if (!$handler instanceof CmpHandler) {
            throw new InvalidArgumentException('Expected a CMP handler tagged well_known.service.');
        }

        return Cmp::providers($handler, $settings['profiles'] ?? []);
    }

    /**
     * @param Settings $settings
     * @return list<Brski>
     */
    private function brski(string $origin, array $settings): array
    {
        if ($settings['mode'] === 'redirect') {
            return [Brski::redirect($origin, $settings['location'] ?? '')];
        }
        $handler = $this->taggedService($settings['provider'] ?? '');
        if (!$handler instanceof BrskiHandler) {
            throw new InvalidArgumentException('Expected a BRSKI handler tagged well_known.service.');
        }

        return Brski::providers($handler);
    }

    private function applicationFile(string $origin, string $mode, string $name, string $target): AppSpecific
    {
        if ($mode === 'redirect') {
            return AppSpecific::redirect($name, $origin, $target);
        }
        $store = $this->taggedService($target);
        if (!$store instanceof AppSpecificStore) {
            throw new InvalidArgumentException('Expected an appspecific store tagged well_known.service.');
        }

        return AppSpecific::publish($name, $store);
    }

    /**
     * @param Settings $settings
     * @return list<IdpProxy>
     */
    private function idpProxy(array $settings): array
    {
        $protocols = $settings['protocols'] ?? IdpProxy::DEFAULT_PROTOCOLS;
        if ($settings['mode'] === 'redirect') {
            return IdpProxy::providers($settings['location'] ?? '', $protocols);
        }
        $handler = $this->taggedService($settings['provider'] ?? '');
        if (!$handler instanceof IdpProxyHandler) {
            throw new InvalidArgumentException('Expected an IdP proxy handler tagged well_known.service.');
        }

        return IdpProxy::providers($handler, $protocols);
    }

    /**
     * @param Settings $settings
     * @return list<Hoba>
     */
    private function hoba(array $settings): array
    {
        if ($settings['mode'] === 'redirect') {
            return Hoba::providers($settings['location'] ?? '');
        }
        $handler = $this->taggedService($settings['provider'] ?? '');
        if (!$handler instanceof HobaHandler) {
            throw new InvalidArgumentException('Expected a HOBA handler tagged well_known.service.');
        }

        return Hoba::providers($handler);
    }

    /**
     * @param Settings $settings
     * @return list<LookingGlass>
     */
    private function lookingGlass(array $settings): array
    {
        if ($settings['mode'] === 'redirect') {
            return LookingGlass::providers($settings['location'] ?? '');
        }
        $handler = $this->taggedService($settings['provider'] ?? '');
        if (!$handler instanceof LookingGlassHandler) {
            throw new InvalidArgumentException('Expected a Looking Glass handler tagged well_known.service.');
        }

        return LookingGlass::providers($handler);
    }

    /** @param Settings $settings */
    private function pkiValidation(array $settings): PkiValidation
    {
        if ($settings['mode'] === 'redirect') {
            return new PkiValidation($settings['location'] ?? '');
        }
        $handler = $this->taggedService($settings['provider'] ?? '');
        if (!$handler instanceof PkiValidationHandler) {
            throw new InvalidArgumentException('Expected a pki-validation handler tagged well_known.service.');
        }

        return new PkiValidation($handler);
    }

    /** @param Settings $settings */
    private function genid(array $settings): Genid
    {
        if ($settings['mode'] === 'redirect') {
            return new Genid($settings['location'] ?? '');
        }
        $handler = $this->taggedService($settings['provider'] ?? '');
        if (!$handler instanceof GenidHandler) {
            throw new InvalidArgumentException('Expected a genid handler tagged well_known.service.');
        }

        return new Genid($handler);
    }

    /** @param Settings $settings */
    private function ni(array $settings): Ni
    {
        if ($settings['mode'] === 'redirect') {
            return new Ni($settings['location'] ?? '');
        }
        $handler = $this->taggedService($settings['provider'] ?? '');
        if (!$handler instanceof NiHandler) {
            throw new InvalidArgumentException('Expected an NI handler tagged well_known.service.');
        }

        return new Ni($handler);
    }

    /** @param Settings $settings */
    private function ohttpGateway(array $settings): OhttpGateway
    {
        if ($settings['mode'] === 'redirect') {
            return new OhttpGateway($settings['location'] ?? '');
        }
        $handler = $this->taggedService($settings['provider'] ?? '');
        if (!$handler instanceof OhttpGatewayHandler) {
            throw new InvalidArgumentException('Expected an OHTTP gateway handler tagged well_known.service.');
        }

        return new OhttpGateway($handler);
    }

    /** @param Settings $settings */
    private function acme(string $origin, array $settings): AcmeChallenge
    {
        if ($settings['mode'] === 'redirect') {
            return AcmeChallenge::redirect($origin, $settings['location'] ?? '');
        }
        $id = $settings['provider'] ?? '';
        $store = $this->taggedService($id);
        if (!$store instanceof AcmeChallengeStore) {
            throw new InvalidArgumentException('Expected an ACME challenge store tagged well_known.service.');
        }

        return new AcmeChallenge($store);
    }

    /** @param Settings $settings */
    private function assessHttp(
        string $origin,
        string $id,
        array $settings,
        ValidationProfile $profile,
        DateTimeImmutable $now,
    ): PublicationAssessment {
        $route = Route::tryFrom($id) ?? throw new InvalidArgumentException('Unknown HTTP endpoint.');
        if ($settings['mode'] === 'redirect') {
            $this->redirectPath($route);

            return PublicationAssessor::route($route, $origin, $this->redirectLocation($settings, $origin), $profile);
        }

        if ($settings['mode'] !== 'dynamic' || $route->isRedirect()) {
            throw new InvalidArgumentException('Unknown dynamic endpoint.');
        }

        self::assertDynamicOptions($route, $settings);
        if ($route === Route::WebFinger) {
            return $this->assessWebFinger($route, $settings['provider'] ?? '', $origin, $profile);
        }

        $document = $this->httpDocument($route, $settings);

        return PublicationAssessor::document($document, $origin, PublicationMode::Dynamic, $profile, $now);
    }

    /** @param Settings $settings */
    private function httpDocument(Route $route, array $settings): Document
    {
        if (
            ($route === Route::MatrixClient || $route === Route::MatrixServer)
            && ($settings['fields'] ?? []) === []
        ) {
            $settings['fields'] = array_intersect_key($settings, array_flip(AuthoringOptions::dynamic($route)));
        }

        return $this->document($route->value, $settings);
    }

    private function assessWebFinger(
        Route $route,
        string $provider,
        string $origin,
        ValidationProfile $profile,
    ): PublicationAssessment {
        if (!$this->providers->has($provider)) {
            throw new InvalidArgumentException('Expected a tagged WebFinger provider service.');
        }

        return PublicationAssessor::route($route, $origin, profile: $profile);
    }

    /** @param Settings $settings */
    private function dynamicPath(Route $route, string $id, array $settings, string $origin): string
    {
        return match ($route) {
            Route::WebFinger, Route::MatrixClient, Route::MatrixServer => '/.well-known/' . $route->value,
            default => (Standard::tryFrom($id) ?? throw new InvalidArgumentException('Unknown document.'))
                ->publicationPath($this->document($id, $settings), $origin, $this->validationProfile()),
        };
    }

    /** @return iterable<array{string, string, Settings}> */
    private function httpSettings(): iterable
    {
        foreach ($this->scopes() as $origin => $scope) {
            foreach ($scope['endpoints'] ?? [] as $id => $settings) {
                if (
                    \in_array($id, self::SERVICE_IDS, true)
                    || !$settings['enabled'] || \in_array($settings['mode'], ['static', 'external'], true)
                ) {
                    continue;
                }

                yield [$origin, $id, $settings];
            }
        }
    }

    private function redirectPath(Route $route): string
    {
        if (!$route->isRedirect()) {
            throw new InvalidArgumentException('Unknown redirect endpoint.');
        }

        return '/.well-known/' . $route->value;
    }

    private function hasTopLevelPublications(): bool
    {
        return array_intersect_key($this->config, ['output_directory' => true, 'state_directory' => true]) !== []
            || ($this->config['services'] ?? []) !== []
            || ($this->config['endpoints'] ?? []) !== [];
    }

    /** @return array<string, Scope> */
    private function scopes(): array
    {
        $scopes = [];
        $origin = $this->config['origin'] ?? null;
        if ($origin !== null) {
            $scopes[$origin] = $this->config;
        } elseif ($this->hasTopLevelPublications()) {
            throw new InvalidArgumentException('Top-level publication configuration requires an origin.');
        }
        foreach ($this->config['hosts'] ?? [] as $host => $scope) {
            $hostOrigin = 'https://' . $host;
            if (isset($scopes[$hostOrigin])) {
                throw new InvalidArgumentException('Duplicate publication origin.');
            }
            $scopes[$hostOrigin] = $scope;
        }

        // Reuse the public core origin checks even for static-only scopes.
        new EndpointResolver(array_fill_keys(array_keys($scopes), []));

        return $scopes;
    }

    /**
     * @param Scope $scope
     * @return array<string, array<array-key, mixed>>
     */
    private function staticEndpoints(array $scope): array
    {
        $endpoints = [];
        foreach ($scope['endpoints'] ?? [] as $id => $settings) {
            if (!$settings['enabled'] || $settings['mode'] !== 'static') {
                continue;
            }
            $endpoints[$id] = ['enabled' => $settings['enabled'], 'mode' => 'static'] + ($settings['fields'] ?? []);
        }

        return $endpoints;
    }

    /** @param Settings $settings */
    private function redirect(string $id, array $settings, string $origin): Endpoint
    {
        $route = Route::tryFrom($id) ?? throw new InvalidArgumentException('Unknown redirect endpoint.');
        return Endpoint::redirect($route, $this->redirectLocation($settings, $origin), $this->validationProfile());
    }

    /** @param Settings $settings */
    private function redirectLocation(array $settings, string $origin): string
    {
        return isset($settings['route'])
            ? $this->generateLocation($settings['route'], $origin)
            : ($settings['location'] ?? throw new InvalidArgumentException('A redirect requires route or location.'));
    }

    private function generateLocation(string $route, string $origin): string
    {
        $router = $this->router ?? throw new InvalidArgumentException('Symfony route targets require a router.');
        $parsed = Origin::fromString($origin);
        $context = new RequestContext(
            host: $parsed->host,
            scheme: $parsed->scheme,
            httpPort: $parsed->scheme === 'http' ? $parsed->port : 80,
            httpsPort: $parsed->scheme === 'https' ? $parsed->port : 443,
        );
        $generator = new UrlGenerator($router->getRouteCollection(), $context);
        $location = $generator->generate($route, [], UrlGenerator::ABSOLUTE_PATH);
        if (!str_starts_with($location, '/') || str_starts_with($location, '//')) {
            throw new InvalidArgumentException('A Symfony route target must use the configured origin.');
        }

        return $location;
    }

    /** @param Settings $settings */
    private function dynamic(string $id, array $settings, string $origin): Endpoint
    {
        $route = Route::tryFrom($id) ?? throw new InvalidArgumentException('Unknown dynamic endpoint.');
        self::assertDynamicOptions($route, $settings);

        $profile = $this->validationProfile();

        return match ($route) {
            Route::WebFinger => Endpoint::webFinger($this->provider($settings['provider'] ?? ''), $profile),
            default => Endpoint::discovery($this->httpDocument($route, $settings), $origin, $profile),
        };
    }

    /** @param Settings $settings */
    private static function assertDynamicOptions(?Route $route, array $settings): void
    {
        $options = AuthoringOptions::dynamic($route);
        $configuredOptions = array_diff_key($settings, ['enabled' => true, 'mode' => true]);
        if (($configuredOptions['fields'] ?? null) === []) {
            unset($configuredOptions['fields']);
        }
        if (isset($configuredOptions['fields']) && ($route === Route::MatrixClient || $route === Route::MatrixServer)) {
            $options = ['fields'];
        }
        if (array_diff(array_keys($configuredOptions), $options) !== []) {
            throw new InvalidArgumentException('Dynamic options do not match the endpoint.');
        }
    }

    /** @param Settings $settings */
    private function document(string $id, array $settings): Document
    {
        $config = Configuration::fromArray([
            'endpoints' => [$id => ['enabled' => true] + ($settings['fields'] ?? [])],
        ]);

        return $config->documents[$id] ?? throw new InvalidArgumentException('Unknown dynamic endpoint.');
    }

    private function provider(string $id): WebFingerProvider
    {
        $provider = $this->providers->has($id) ? $this->providers->get($id) : null;
        if (!$provider instanceof WebFingerProvider) {
            throw new InvalidArgumentException('Expected a tagged WebFinger provider service.');
        }

        return $provider;
    }
}
