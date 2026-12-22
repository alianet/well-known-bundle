<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\DependencyInjection;

use Alianet\WellKnown\Http\ServiceProvider;
use Alianet\WellKnown\Http\WebFingerProvider;
use Alianet\WellKnownBundle\Configuration\ConfiguredPublications;
use Alianet\WellKnownBundle\Console\CatalogCommand;
use Alianet\WellKnownBundle\Console\PublicationCommand;
use Alianet\WellKnownBundle\Http\WellKnownController;
use Alianet\WellKnownBundle\Routing\WellKnownRouteLoader;
use Symfony\Component\DependencyInjection\Argument\ServiceLocatorArgument;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Reference;

final class WellKnownExtension extends Extension
{
    public const string SERVICE_TAG = 'well_known.service';
    public const string PROVIDER_TAG = 'well_known.webfinger_provider';

    /** @param array<array-key, mixed> $configs */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration(new Configuration(), $configs);
        $container->registerForAutoconfiguration(ServiceProvider::class)->addTag(self::SERVICE_TAG);
        $container->registerForAutoconfiguration(WebFingerProvider::class)->addTag(self::PROVIDER_TAG);
        $container->register(ConfiguredPublications::class)
            ->setArguments([
                $config,
                new ServiceLocatorArgument(new TaggedIteratorArgument(self::PROVIDER_TAG, needsIndexes: true)),
                new Reference('router', ContainerBuilder::NULL_ON_INVALID_REFERENCE),
                new ServiceLocatorArgument(new TaggedIteratorArgument(self::SERVICE_TAG, needsIndexes: true)),
            ]);
        foreach (CatalogCommand::DESCRIPTIONS as $name => $description) {
            $container->register($name, CatalogCommand::class)
                ->setArguments([$name])
                ->addTag('console.command', ['command' => $name, 'description' => $description]);
        }
        foreach (PublicationCommand::DESCRIPTIONS as $name => $description) {
            $container->register($name, PublicationCommand::class)
                ->setArguments([$name, new Reference(ConfiguredPublications::class)])
                ->addTag('console.command', ['command' => $name, 'description' => $description]);
        }
        $container->register(WellKnownRouteLoader::class)
            ->setArguments([new Reference(ConfiguredPublications::class)])
            ->addTag('routing.loader');
        $container->register(WellKnownController::class)
            ->setArguments([new Reference(ConfiguredPublications::class)])
            ->addTag('controller.service_arguments');
    }
}
