<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\DependencyInjection;

use Alianet\WellKnown\Document\ValidationProfile;
use Alianet\WellKnownBundle\Configuration\AuthoringOptions;
use LogicException;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\NodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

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
        $endpoint = $scope->children()
            ->arrayNode('endpoints')
            ->normalizeKeys(false)
            ->useAttributeAsKey('id')
            ->arrayPrototype();
        $endpoint->validate()
            ->ifTrue(static fn(array $value): bool => isset($value['route'], $value['location']))
            ->thenInvalid('Configure either route or location for a redirect.');
        $endpoint->validate()
            ->ifTrue(self::hasUnexpectedOptions(...))
            ->thenInvalid('Endpoint options do not match the publication mode.');

        $options = $endpoint->children();
        $options->booleanNode('enabled')->defaultValue(AuthoringOptions::DEFAULT_ENABLED);
        $options->enumNode('mode')->values(array_keys(AuthoringOptions::MODES))->defaultValue(AuthoringOptions::DEFAULT_MODE);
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
