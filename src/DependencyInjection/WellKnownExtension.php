<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\DependencyInjection;

use Alianet\WellKnown\Http\AcmeChallengeStore;
use Alianet\WellKnown\Http\AppSpecificStore;
use Alianet\WellKnown\Http\BrskiHandler;
use Alianet\WellKnown\Http\CmpHandler;
use Alianet\WellKnown\Http\CyclicTriggerHandler;
use Alianet\WellKnown\Http\EstHandler;
use Alianet\WellKnown\Http\GenidHandler;
use Alianet\WellKnown\Http\HobaHandler;
use Alianet\WellKnown\Http\IdpProxyHandler;
use Alianet\WellKnown\Http\LookingGlassHandler;
use Alianet\WellKnown\Http\NiHandler;
use Alianet\WellKnown\Http\OhttpGatewayHandler;
use Alianet\WellKnown\Http\PkiValidationHandler;
use Alianet\WellKnown\Http\ServiceProvider;
use Alianet\WellKnown\Http\StunKeyHandler;
use Alianet\WellKnown\Http\WebFingerProvider;
use Alianet\WellKnownBundle\Configuration\ConfiguredPublications;
use Alianet\WellKnownBundle\Console\CatalogCommand;
use Alianet\WellKnownBundle\Console\PublicationCommand;
use Alianet\WellKnownBundle\Http\WellKnownController;
use Alianet\WellKnownBundle\Routing\AcmeRequestListener;
use Alianet\WellKnownBundle\Routing\IdpProxyRequestListener;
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
        /** @var array{client?: array{enabled: bool|string}, endpoints: array<string, array{enabled: bool, mode: string}>, hosts: array<string, array{endpoints: array<string, array{enabled: bool, mode: string}>}>} $config */
        $config = $this->processConfiguration(new Configuration(), $configs);
        ClientServices::registerIfEnabled($container, $config['client']['enabled'] ?? false);
        unset($config['client']);

        foreach ([StunKeyHandler::class, CyclicTriggerHandler::class, CmpHandler::class, EstHandler::class, GenidHandler::class, PkiValidationHandler::class, NiHandler::class, OhttpGatewayHandler::class, HobaHandler::class, IdpProxyHandler::class, LookingGlassHandler::class, BrskiHandler::class, AppSpecificStore::class, AcmeChallengeStore::class] as $contract) {
            $container->registerForAutoconfiguration($contract)->addTag(self::SERVICE_TAG);
        }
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
        $scopes = [$config, ...array_values($config['hosts'])];
        if (self::manages($scopes, 'acme-challenge')) {
            $container->register(AcmeRequestListener::class)
                ->setArguments([new Reference('router')])
                ->addTag('kernel.event_listener', ['event' => 'kernel.request', 'priority' => 33]);
        }
        if (self::manages($scopes, 'idp-proxy')) {
            $container->register(IdpProxyRequestListener::class)
                ->addTag('kernel.event_listener', ['event' => 'kernel.request', 'priority' => 31]);
        }
        $container->register(WellKnownRouteLoader::class)
            ->setArguments([new Reference(ConfiguredPublications::class)])
            ->addTag('routing.loader');
        $container->register(WellKnownController::class)
            ->setArguments([new Reference(ConfiguredPublications::class)])
            ->addTag('controller.service_arguments');
    }

    /** @param list<array{endpoints: array<string, array{enabled: bool, mode: string}>}> $scopes */
    private static function manages(array $scopes, string $id): bool
    {
        foreach ($scopes as $scope) {
            $endpoint = $scope['endpoints'][$id] ?? null;
            if ($endpoint !== null && $endpoint['enabled'] && $endpoint['mode'] !== 'external') {
                return true;
            }
        }

        return false;
    }
}
