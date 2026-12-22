<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Configuration;

use Alianet\WellKnown\Capability\ResourceCatalog;
use Alianet\WellKnown\Configuration\AuthoringSchema;
use Alianet\WellKnown\Http\Ashrae;
use Alianet\WellKnown\Http\Coap;
use Alianet\WellKnown\Http\CoapEap;
use Alianet\WellKnown\Http\Dots;
use Alianet\WellKnown\Http\Edhoc;
use Alianet\WellKnown\Http\Masque;
use Alianet\WellKnown\Http\Mercure;
use Alianet\WellKnown\Http\Rd;
use Alianet\WellKnown\Http\Route;
use Alianet\WellKnown\Http\Thread;

final class AuthoringOptions
{
    public const int VERSION = 1;

    public const array DIRECTORIES = ['output_directory', 'state_directory'];

    public const string DEFAULT_MODE = 'static';

    public const bool DEFAULT_ENABLED = false;

    public const array MODES = [
        'static' => ['fields'],
        'dynamic' => ['fields', 'provider', 'homeserver', 'identity_server', 'server'],
        'redirect' => ['route', 'location'],
        'external' => [],
    ];

    public static function externalNotice(string $id): ?string
    {
        $service = [
            'ashrae' => Ashrae::class,
            'coap' => Coap::class,
            'coap-eap' => CoapEap::class,
            'masque' => Masque::class,
            'mercure' => Mercure::class,
            'dots' => Dots::class,
            'edhoc' => Edhoc::class,
            'rd' => Rd::class,
            'thread' => Thread::class,
        ][$id] ?? null;

        return $service !== null && class_exists($service) ? $service::NOTICE : null;
    }

    public static function defaultMode(string $id): string
    {
        if (self::externalNotice($id) !== null) {
            return 'external';
        }

        return ResourceCatalog::get($id)?->publicationModes()[0]->value ?? self::DEFAULT_MODE;
    }

    /** @return list<string> */
    public static function scalarOptions(): array
    {
        return array_values(array_diff(array_unique(array_merge(...array_values(self::MODES))), ['fields']));
    }

    /** @return list<string> */
    public static function dynamic(?Route $route): array
    {
        return match ($route) {
            Route::WebFinger => ['provider'],
            Route::MatrixClient => ['homeserver', 'identity_server'],
            Route::MatrixServer => ['server'],
            default => ['fields'],
        };
    }

    /** @return array<string, mixed> Bundle endpoint authoring overlay for the Core catalog. */
    public static function schema(): array
    {
        $defaults = [];
        foreach (ResourceCatalog::all() as $resource) {
            $defaults[$resource->id] = self::defaultMode($resource->id);
        }

        return [
            'version' => self::VERSION,
            'core' => AuthoringSchema::load()->catalog(),
            'scope' => [
                'root' => 'well_known',
                'origin' => ['type' => 'string', 'requiredForTopLevelPublication' => true],
                'validation_profile' => ['source' => 'core.profiles', 'defaultSource' => 'core.defaultProfile'],
                'directories' => array_fill_keys(self::DIRECTORIES, 'string'),
                'services' => 'List of tagged service IDs for this origin. Empty by default.',
                'hosts' => 'Map from HTTPS authorities to scopes with directories, endpoints and services.',
            ],
            'defaultMode' => self::DEFAULT_MODE,
            'defaultModesById' => $defaults,
            'defaultEnabled' => self::DEFAULT_ENABLED,
            'optionTypes' => ['fields' => 'object', 'files' => 'object', 'profiles' => 'list<string>', 'labels' => 'list<string>', 'protocols' => 'list<string>'] + array_fill_keys(self::scalarOptions(), 'string'),
            'fieldNormalization' => 'Use exact field keys in fields. Dynamic Matrix accepts fields or inline options exclusively. WebFinger uses provider.',
            'optionsByMode' => self::MODES,
            'optionsByEndpoint' => [
                'appspecific' => ['dynamic' => ['files'], 'redirect' => ['files'], 'external' => []],
                'ashrae' => ['external' => []],
                'coap' => ['external' => []],
                'coap-eap' => ['external' => []],
                'dots' => ['external' => []],
                'masque' => ['external' => []],
                'mercure' => ['external' => []],
                'edhoc' => ['external' => []],
                'rd' => ['external' => []],
                'thread' => ['external' => []],
                'brski' => ['dynamic' => ['provider'], 'redirect' => ['location'], 'external' => []],
                'cmp' => ['dynamic' => ['provider', 'profiles'], 'redirect' => ['location', 'profiles'], 'external' => []],
                'est' => ['dynamic' => ['provider', 'labels'], 'redirect' => ['location', 'labels'], 'external' => []],
                'genid' => ['dynamic' => ['provider'], 'redirect' => ['location'], 'external' => []],
                'pki-validation' => ['dynamic' => ['provider'], 'redirect' => ['location'], 'external' => []],
                'ni' => ['dynamic' => ['provider'], 'redirect' => ['location'], 'external' => []],
                'ohttp-gateway' => ['dynamic' => ['provider'], 'redirect' => ['location'], 'external' => []],
                'hoba' => ['dynamic' => ['provider'], 'redirect' => ['location'], 'external' => []],
                'looking-glass' => ['dynamic' => ['provider'], 'redirect' => ['location'], 'external' => []],
                'idp-proxy' => ['dynamic' => ['provider', 'protocols'], 'redirect' => ['location', 'protocols'], 'external' => []],
                'cyclic-trigger' => ['dynamic' => ['provider'], 'external' => []],
                'stun-key' => ['dynamic' => ['provider'], 'external' => []],
            ],
            'dynamicInlineOptions' => [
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
                Route::WebFinger->value => self::dynamic(Route::WebFinger),
                Route::MatrixClient->value => self::dynamic(Route::MatrixClient),
                Route::MatrixServer->value => self::dynamic(Route::MatrixServer),
            ],
            'enabledDynamicRequirements' => [
                'brski' => ['required' => ['provider'], 'description' => 'Service ID of a tagged BRSKI handler.'],
                'cmp' => ['required' => ['provider'], 'description' => 'Service ID of a tagged CMP handler.'],
                'est' => ['required' => ['provider'], 'description' => 'Service ID of a tagged EST handler.'],
                'genid' => ['required' => ['provider'], 'description' => 'Service ID of a tagged genid handler.'],
                'pki-validation' => ['required' => ['provider'], 'description' => 'Service ID of a tagged pki-validation handler.'],
                'ni' => ['required' => ['provider'], 'description' => 'Service ID of a tagged ni handler.'],
                'ohttp-gateway' => ['required' => ['provider'], 'description' => 'Service ID of a tagged OHTTP gateway handler.'],
                'hoba' => ['required' => ['provider'], 'description' => 'Service ID of a tagged HOBA handler.'],
                'looking-glass' => ['required' => ['provider'], 'description' => 'Service ID of a tagged Looking Glass handler.'],
                'idp-proxy' => ['required' => ['provider'], 'description' => 'Service ID of a tagged IdP proxy handler.'],
                'cyclic-trigger' => ['required' => ['provider'], 'description' => 'Service ID of a tagged cyclic trigger handler.'],
                'stun-key' => ['required' => ['provider'], 'description' => 'Service ID of a tagged STUN key handler.'],
                'appspecific' => [
                    'required' => ['files'],
                    'description' => 'Map reverse DNS file names to tagged application store IDs.',
                ],
                'acme-challenge' => [
                    'required' => ['provider'],
                    'description' => 'Service ID of a tagged ACME challenge store.',
                ],
                Route::WebFinger->value => [
                    'required' => ['provider'],
                    'description' => 'Service ID of a tagged WebFinger provider. Symfony resolves it at runtime.',
                ],
                Route::MatrixClient->value => ['required' => ['homeserver'], 'alternative' => 'fields'],
                Route::MatrixServer->value => ['required' => ['server'], 'alternative' => 'fields'],
            ],
            'redirectRequirements' => [
                'brski' => ['required' => ['location'], 'format' => 'https-origin', 'operation' => 'requestvoucher'],
                'cmp' => ['required' => ['location'], 'format' => 'https-origin'],
                'est' => ['required' => ['location'], 'format' => 'https-origin'],
                'genid' => ['required' => ['location'], 'format' => 'safe-redirect-base'],
                'pki-validation' => ['required' => ['location'], 'format' => 'safe-redirect-base'],
                'ni' => ['required' => ['location'], 'format' => 'safe-redirect-base'],
                'ohttp-gateway' => ['required' => ['location'], 'format' => 'safe-redirect-without-query'],
                'hoba' => ['required' => ['location'], 'format' => 'same-origin-path'],
                'looking-glass' => ['required' => ['location'], 'format' => 'same-origin-path'],
                'idp-proxy' => ['required' => ['location'], 'format' => 'https-url'],
                'appspecific' => ['required' => ['files'], 'format' => 'name-to-https-origin'],
                'acme-challenge' => ['required' => ['location'], 'format' => 'origin'],
                'mutuallyExclusive' => self::MODES['redirect'],
                'requiredWhenEnabled' => true,
                'description' => 'Supply a location or Symfony route name. The resolved destination is assessed by Core.',
            ],
            'external' => 'Unmanaged ownership marker. Omit document and route options.',
        ];
    }
}
