# Optional Client services

The Symfony integration is available in the development version of the bundle.
Publishing still works with Core 0.2.0 alone. The optional
`alianet/well-known-client` package requires PHP cURL and a compatible build of
`alianet/well-known`. Core 0.2.0 satisfies the current Composer constraint but
lacks Wire. Use matching development builds until compatible releases are available.

On opt-in the bundle checks for Wire parsers, context limits, opaque retention,
response header policy and comparison (`HeaderRule::matchesValues()`), and
JWKS assessment (`ParseResult::jwkSet()` and `JwkSetAssessment::keys()`).
The presence of `WireParser` and `ResponseHeaderPolicy` alone is insufficient.
These checks detect missing APIs. They cannot verify the behavior of an
arbitrary combination of development revisions.

## Enable the services

Register the bundle as described in the [installation guide](../README.md#installation-without-flex).
Install the Client separately in the application and set a literal boolean in
`config/packages/well_known.yaml`.

```yaml
well_known:
    client:
        enabled: true
```

Rebuild the Symfony container after changing the flag or installed packages.
Use environment-specific configuration files for different builds. A runtime
`%env(...)%` placeholder cannot decide which definitions to compile.

| Application | Settings | Result |
| --- | --- | --- |
| Publishing only | Omit `client` or set `enabled: false` | No Client services, even if installed |
| Client only | Use the configuration above | No origin, output or state directories, endpoints or route import required |
| Both | Add `client` alongside the existing publication settings | Same publication routes, files and validation profile |

Enabling the integration without the Client or the required Core APIs fails
the container build with a configuration error. The flag is application-wide.
It cannot be set under `hosts`.

## Read one document

Inject a reader into an application service. Call it explicitly with a target
approved by the application. This example returns only a transport code.

```php
use Alianet\WellKnownClient\Reader\SecurityTxtReader;
use Alianet\WellKnownClient\Result\ResultCode;

final readonly class SecurityContactCheck
{
    public function __construct(private SecurityTxtReader $reader) {}

    public function check(#[\SensitiveParameter] string $origin): ?ResultCode
    {
        return $this->reader->read($origin)->transport;
    }
}
```

The default reader uses the Client's public HTTPS policy with transport disabled.
For a valid HTTPS origin the example returns `ResultCode::TransportDisabled`.
Container compilation, cache warmup and service construction perform no DNS
lookup or HTTP request. The bundle chooses no DNS server.

The private services below support constructor injection. Use the full
namespace prefix `Alianet\WellKnownClient\`.

| Namespace | Types |
| --- | --- |
| `Reader` | `WellKnownReader`, `SecurityTxtReader`, `AssetLinksReader`, `AppleAssociationReader`, `JwksReader` |
| `Discovery` | `OpenIdDiscovery`, `OAuthServerDiscovery`, `OAuthResourceDiscovery`, `WebFingerDiscovery`, `ChangePasswordDiscovery`, `AtprotoDiscovery`, `MtaStsDiscovery` |
| `Discovery` | For `DavDiscovery`, select one of the two services with `#[Autowire(service: 'well_known.client.caldav')]` or `#[Autowire(service: 'well_known.client.carddav')]` from `Symfony\Component\DependencyInjection\Attribute` |

## Supply a trusted reader

For isolated local use, the application can override the `WellKnownReader`
service in `config/services.yaml`. The following example assumes that the
application already provides two private services, a `DestinationPolicy`
with administrator-approved local pins and a matching `SecuredTransport`.

```yaml
services:
    Alianet\WellKnownClient\Reader\WellKnownReader:
        autowire: false
        arguments:
            $policy: '@app.well_known.local_policy'
            $transport: '@app.well_known.secured_transport'
```

All typed readers and discovery services share this reader. For DNS-based
discovery, explicitly supply a trusted `Network\BoundedDnsResolver` under its
full class name. To use an application clock or a private, tenant-specific
Client cache, pass the optional `$clock` or `$cache` constructor arguments
on the reader. Keep policy, transport, DNS and cache scope independent of
request data and the publication validation profile. Retain TLS verification,
address and port pinning, and resource limits. A generic HTTP client alone
cannot enforce the Client transport contract.

Treat remote data as untrusted. Keep response bodies, URLs, headers and key
material out of logs. Evaluate transport, HTTP, parsing, matching, freshness
and trust separately. A parsed document does not establish identity.

## Reading results and testing locally

| Operation | Expected behavior with compatible development builds |
| --- | --- |
| Default public reader | Returns `TransportDisabled` before DNS or HTTP |
| Local JWKS fetch | Use `Result\KeySelection::select()` with the requested ID and algorithm. Only assessed keys can be selected. Skipped keys can still cause an ID collision. |
| Local Matrix client read | Inspect header issues even when `found()` is true. A missing recommended CORS token produces a warning. |

For a development checkout with both real packages installed, run
`vendor/bin/phpunit tools/ClientWireTest.php` separately from `composer test`.
The explicit suite requires the Client and Wire. It uses a pinned local policy
and in-memory HTTP and DNS implementations, and checks the default refusal
separately. The ordinary suite also supports installations without the Client
using isolated constructor doubles. No application configuration changes are required.

## Laravel integration contract

This section describes a future adapter. No Laravel provider ships here.
Its service provider should use `register()` to bind the same readers and
discovery services through deferred factories only when the package is
installed and `well_known.client.enabled` is explicitly true. Default to false
and report incompatible dependencies on opt-in. Keep publication optional
and independent. Resolve the two DAV variants by explicit service ID.
Registration, boot and configuration caching must stay offline. Preserve
the same transport defaults, trusted application overrides and tenant
isolation, including in long-lived workers.
