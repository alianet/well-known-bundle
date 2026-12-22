<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\DependencyInjection;

use Alianet\WellKnown\Capability\ResourceCatalog;
use Alianet\WellKnown\Document\ValidationProfile;
use Alianet\WellKnown\Http\AppSpecific;
use Alianet\WellKnown\Http\Cmp;
use Alianet\WellKnown\Http\Est;
use Alianet\WellKnown\Http\IdpProxy;
use Alianet\WellKnownBundle\Configuration\AuthoringOptions;
use InvalidArgumentException;
use LogicException;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\NodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;

final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $tree = new TreeBuilder('well_known');
        $root = $this->arrayRoot($tree->getRootNode());
        $root->children()
            ->scalarNode('origin')
            ->validate()
            ->ifTrue(static fn(mixed $value): bool => !\is_string($value))
            ->thenInvalid('Expected a string origin.');
        $root->children()
            ->enumNode('validation_profile')
            ->info('Core publication policy. Development and testing enable local publication previews.')
            ->values(array_column(ValidationProfile::cases(), 'value'))
            ->defaultValue(ValidationProfile::Strict->value);
        $this->configureScope($root);

        $host = $root->children()
            ->arrayNode('hosts')
            ->normalizeKeys(false)
            ->useAttributeAsKey('hostname')
            ->arrayPrototype();
        $this->configureScope($host);

        return $tree;
    }

    private function arrayRoot(NodeDefinition $root): ArrayNodeDefinition
    {
        if (!$root instanceof ArrayNodeDefinition) {
            throw new LogicException('Expected an array configuration root.');
        }

        return $root;
    }

    private function configureScope(ArrayNodeDefinition $scope): void
    {
        foreach (AuthoringOptions::DIRECTORIES as $directory) {
            $scope->children()
                ->scalarNode($directory)
                ->validate()
                ->ifTrue(static fn(mixed $value): bool => !\is_string($value))
                ->thenInvalid('Expected a string directory.');
        }
        $scope->validate()->always(static function (array $scope): array {
            if (($scope['services'] ?? []) === []) {
                unset($scope['services']);
            }

            return $scope;
        });
        $scope->children()->arrayNode('services')->scalarPrototype()
            ->validate()->ifTrue(static fn(mixed $id): bool => !\is_string($id) || $id === '')
            ->thenInvalid('Expected a service provider ID.');
        $endpoints = $scope->children()
            ->arrayNode('endpoints')
            ->normalizeKeys(false)
            ->useAttributeAsKey('id');
        $endpoints->validate()->always(self::normalizeEndpoints(...));
        $endpoint = $endpoints->arrayPrototype();
        $endpoint->beforeNormalization()
            ->ifTrue(static fn(mixed $value): bool => \is_array($value) && isset($value['fields'])
                && self::hasInlineMatrixOptions($value))
            ->then(static fn() => throw new InvalidConfigurationException('Use either fields or inline Matrix options.'));
        $endpoint->validate()
            ->ifTrue(static fn(array $value): bool => isset($value['route'], $value['location']))
            ->thenInvalid('Configure either route or location for a redirect.');

        $options = $endpoint->children();
        $options->booleanNode('enabled')->defaultValue(AuthoringOptions::DEFAULT_ENABLED);
        $options->enumNode('mode')->values(array_keys(AuthoringOptions::MODES));
        $options->variableNode('files');
        $options->variableNode('profiles');
        $options->variableNode('labels');
        $options->variableNode('protocols');
        $fields = $options->arrayNode('fields')->normalizeKeys(false)->useAttributeAsKey('name');
        $fields->variablePrototype();
        $fields->validate()
            ->ifTrue(static fn(array $fields): bool => \array_key_exists('enabled', $fields)
                || \array_key_exists('mode', $fields))
            ->thenInvalid('Document fields cannot contain publication settings.');

        foreach (AuthoringOptions::scalarOptions() as $name) {
            $options->scalarNode($name)
                ->validate()->ifTrue(static fn(mixed $value): bool => !\is_string($value))
                ->thenInvalid('Expected a string.');
        }
    }

    /**
     * @param array<array-key, array<string, mixed>> $endpoints
     * @return array<string, array<string, mixed>>
     */
    private static function normalizeEndpoints(array $endpoints): array
    {
        foreach ($endpoints as $id => $settings) {
            if (!\is_string($id) || preg_match('/[\x00-\x1f\x7f]/', $id) === 1) {
                throw new InvalidConfigurationException('Expected a string endpoint ID without control characters.');
            }
            $settings['mode'] ??= AuthoringOptions::defaultMode($id);
            if ($id === 'ohttp-gateway' || $id === 'stun-key') {
                self::validateServiceStrings($id, $settings);
            }
            self::validateSettings($id, $settings);
            $endpoints[$id] = $settings;
        }

        return $endpoints;
    }

    /** @param array<string, mixed> $settings */
    private static function validateSettings(string $id, array $settings): void
    {
        $notice = AuthoringOptions::externalNotice($id);
        if ($notice !== null && $settings['mode'] !== 'external') {
            throw new InvalidConfigurationException('Unsupported publication mode for ' . $id . '. Use external. ' . $notice);
        }
        self::validateOptions($id, $settings);
        if (
            $settings['enabled'] === true && $settings['mode'] !== 'external'
            && !\in_array($settings['mode'], array_column(ResourceCatalog::get($id)?->publicationModes() ?? [], 'value'), true)
        ) {
            throw new InvalidConfigurationException('Unsupported publication mode for endpoint ' . $id . '.');
        }
        if ($id === 'acme-challenge' && $settings['enabled'] === true) {
            self::validateAcme($settings);
        }
        if (($settings['fields'] ?? []) !== [] && self::hasInlineMatrixOptions($settings)) {
            throw new InvalidConfigurationException('Use either fields or inline Matrix options.');
        }
    }

    /** @param array<string, mixed> $settings */
    private static function validateServiceStrings(string $id, array $settings): void
    {
        foreach (['provider', 'location'] as $name) {
            $value = $settings[$name] ?? '';
            if (!\is_string($value) || preg_match('/[[:cntrl:]]|PRIVATE KEY-----/i', $value) !== 0) {
                throw new InvalidConfigurationException('Invalid service setting for ' . strtoupper($id) . '.');
            }
        }
    }

    /** @param array<string, mixed> $settings */
    private static function validateOptions(string $id, array $settings): void
    {
        if ($id === 'cyclic-trigger' || $id === 'stun-key') {
            if (!\in_array($settings['mode'], ['dynamic', 'external'], true)) {
                throw new InvalidConfigurationException('Unsupported publication mode for ' . $id . '. Use dynamic or external.');
            }
            self::validateHandlerOptions($id, $settings);
            return;
        }
        if (\in_array($id, ['brski', 'cmp', 'est', 'genid', 'pki-validation', 'ni', 'ohttp-gateway', 'hoba', 'idp-proxy', 'looking-glass'], true)) {
            self::validateHandlerOptions(strtoupper($id), $settings);
            return;
        }
        if ($id === 'appspecific' && \in_array($settings['mode'], ['dynamic', 'redirect'], true)) {
            self::validateFiles($settings);
            return;
        }
        if (self::hasUnexpectedOptions($settings)) {
            throw new InvalidConfigurationException('Endpoint options do not match the publication mode.');
        }
    }

    /** @param array<string, mixed> $settings */
    private static function validateHandlerOptions(string $name, array $settings): void
    {
        $mode = $settings['mode'];
        $keys = ['dynamic' => 'provider', 'redirect' => 'location', 'external' => null];
        if (!\is_string($mode) || !\array_key_exists($mode, $keys)) {
            throw new InvalidConfigurationException('Unsupported publication mode for ' . $name . '. Use dynamic, redirect or external.');
        }
        $key = $keys[$mode];
        if ($name === 'IDP-PROXY' && $mode !== 'external' && \array_key_exists('protocols', $settings)) {
            self::validateProtocols($settings['protocols']);
            unset($settings['protocols']);
        }
        if ($name === 'EST' && $mode !== 'external' && \array_key_exists('labels', $settings)) {
            self::validateLabels($settings['labels']);
            unset($settings['labels']);
        }
        if ($name === 'CMP' && $mode !== 'external' && \array_key_exists('profiles', $settings)) {
            self::validateProfiles($settings['profiles']);
            unset($settings['profiles']);
        }
        if (self::invalidHandlerOptions($settings)) {
            throw new InvalidConfigurationException('Unexpected ' . $name . ' option for the selected mode.');
        }
        if ($settings['enabled'] === true && $key !== null && ($settings[$key] ?? '') === '') {
            throw new InvalidConfigurationException($name . ' requires a non-empty ' . $key . '.');
        }
    }

    private static function validateProtocols(mixed $protocols): void
    {
        if (!class_exists(IdpProxy::class)) {
            throw new InvalidConfigurationException('IDP-PROXY protocols require compatible Core.');
        }
        try {
            IdpProxy::paths($protocols);
        } catch (InvalidArgumentException $exception) {
            throw new InvalidConfigurationException('Invalid IDP-PROXY protocols.', previous: $exception);
        }
    }

    private static function validateLabels(mixed $labels): void
    {
        if (!class_exists(Est::class)) {
            throw new InvalidConfigurationException('EST labels require compatible Core.');
        }
        try {
            Est::paths($labels);
        } catch (InvalidArgumentException $exception) {
            throw new InvalidConfigurationException('Invalid EST labels.', previous: $exception);
        }
    }

    private static function validateProfiles(mixed $profiles): void
    {
        if (!class_exists(Cmp::class)) {
            throw new InvalidConfigurationException('CMP profiles require compatible Core.');
        }
        try {
            Cmp::paths($profiles);
        } catch (InvalidArgumentException $exception) {
            throw new InvalidConfigurationException('Invalid CMP profiles.', previous: $exception);
        }
    }

    /** @param array<string, mixed> $settings */
    private static function invalidHandlerOptions(array $settings): bool
    {
        return self::hasUnexpectedOptions($settings) || isset($settings['route'])
            || self::hasInlineMatrixOptions($settings) || ($settings['fields'] ?? []) !== [];
    }

    /** @param array<string, mixed> $settings */
    private static function validateFiles(array $settings): void
    {
        $files = $settings['files'] ?? [];
        if (
            !\is_array($files) || ($settings['enabled'] === true && $files === []) || ($settings['fields'] ?? []) !== []
            || array_diff(array_keys($settings), ['mode', 'enabled', 'files', 'fields']) !== []
            || !class_exists(AppSpecific::class)
        ) {
            throw new InvalidConfigurationException('Expected appspecific files with compatible Core.');
        }
        foreach ($files as $name => $target) {
            if (!\is_string($name) || !\is_string($target) || trim($target) === '') {
                throw new InvalidConfigurationException('Expected appspecific file names mapped to service IDs or origins.');
            }
            try {
                AppSpecific::path($name);
            } catch (InvalidArgumentException $exception) {
                throw new InvalidConfigurationException($exception->getMessage(), previous: $exception);
            }
        }
    }

    /** @param array<string, mixed> $settings */
    private static function validateAcme(array $settings): void
    {
        if ($settings['mode'] === 'redirect' && !isset($settings['location'])) {
            throw new InvalidConfigurationException('ACME delegation requires a fixed origin in location.');
        }
        if ($settings['mode'] !== 'dynamic') {
            return;
        }
        if (
            ($settings['provider'] ?? '') === '' || ($settings['fields'] ?? []) !== []
            || self::hasInlineMatrixOptions($settings)
        ) {
            throw new InvalidConfigurationException('Dynamic ACME requires only a tagged store in provider.');
        }
    }

    /** @param array<array-key, mixed> $value */
    private static function hasInlineMatrixOptions(array $value): bool
    {
        return isset($value['homeserver']) || isset($value['identity_server']) || isset($value['server']);
    }

    /** @param array<array-key, mixed> $value */
    private static function hasUnexpectedOptions(array $value): bool
    {
        if (($value['fields'] ?? null) === []) {
            unset($value['fields']);
        }
        $mode = $value['mode'] ?? null;
        $allowed = \is_string($mode) ? AuthoringOptions::MODES[$mode] ?? [] : [];

        return array_diff(array_keys($value), ['enabled', 'mode', ...$allowed]) !== [];
    }
}
