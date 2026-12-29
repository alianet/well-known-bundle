# Alianet Well-Known Bundle

Symfony bundle for Alianet Well-Known. It normalizes application configuration
into core publication configuration and can serve configured HTTP endpoints
through a Symfony route import. See the [0.2.0 release notes](docs/releases/0.2.0.md)
and [changelog](CHANGELOG.md).

The development version also offers [optional Client services](docs/client.md)
for reading one resource at a time. They are disabled by default and work
independently of publishing.

Bundle 0.2.0 requires PHP `^8.3`, Core `^0.2.0` and Symfony
`^6.4.51 || ^7.4.24 || ^8.1.12` on compatible PHP runtimes. If your project
explicitly requires Core 0.1.x, [upgrade both packages together](docs/releases/0.2.0.md).
Symfony FrameworkBundle is a runtime dependency for controller and routing integration.

## IANA coverage

Run `bin/console well-known:list` for current handled and total registrations
and the missing suffixes. Use `bin/console well-known:describe matrix` to see both paths
behind one registration. Vendor resources and retained removals stay outside
the count. The report describes capabilities regardless of enabled endpoints.

## Supported Well-Known URIs

<!-- BEGIN GENERATED STANDARD CATALOG -->

[Browse the standard guides](docs/standards/README.md) · [Complete registry catalog](https://github.com/alianet/well-known/blob/HEAD/docs/registry.md)

Publication is opt-in. Core levels describe catalog entries (L0), proof publication (L1), validated and rendered documents (L2), and HTTP lookups or redirects (L3). Consumer level C0 records catalog metadata for offline consumers.

The registry also lists resources without a publication profile. Each of `matrix` and `tor-relay` has two supported paths below. Neither base path has an endpoint.

OAuth and OpenID Connect discovery support static publication for root identifiers. Identifiers with path segments require an HTTP adapter.

Use `external` to leave ownership to your deployment. It creates no bundle routes or files.

### Security and privacy

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/brski/{operation}` | Device bootstrapping with application-managed vouchers. | L3 | C0 | Dynamic, Redirect, External | Route options | [Guide](docs/standards/brski.md) |
| `/.well-known/change-password` | Password change page discovery. | L3 | C0 | Redirect, External | Route options | [Guide](docs/standards/change-password.md) |
| `/.well-known/cmp` | Certificate management over HTTP with an application PKI handler. | L3 | C0 | Dynamic, Redirect, External | Route options | [Guide](docs/standards/cmp.md) |
| `/.well-known/coap-eap` | EAP authentication over CoAP. | L0 | C0 | External | — | [Guide](docs/standards/coap-eap.md) |
| `/.well-known/dnt-policy.txt` | EFF Do Not Track policy commitment. | L1 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/dnt-policy.txt.md) |
| `/.well-known/dots/{operation}` | DDoS mitigation signaling over CoAP. | L0 | C0 | External | — | [Guide](docs/standards/dots.md) |
| `/.well-known/edhoc` | EDHOC key exchange over CoAP. | L0 | C0 | External | — | [Guide](docs/standards/edhoc.md) |
| `/.well-known/est/{operation}` | Certificate enrollment over secure transport with an application handler. | L3 | C0 | Dynamic, Redirect, External | Route options | [Guide](docs/standards/est.md) |
| `/.well-known/gpc.json` | Global Privacy Control declaration. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/gpc.json.md) |
| `/.well-known/http-opportunistic` | HTTP origins for opportunistic encryption (Historic). | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/http-opportunistic.md) |
| `/.well-known/mud` | Manufacturer Usage Description file at the withdrawn registration. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/mud.md) |
| `/.well-known/ohttp-gateway` | Oblivious HTTP key discovery and encapsulated requests. | L3 | C0 | Dynamic, Redirect, External | Route options | [Guide](docs/standards/ohttp-gateway.md) |
| `/.well-known/privacy-sandbox-attestations.json` | Google Privacy Sandbox attestation file (deprecated). | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/privacy-sandbox-attestations.json.md) |
| `/.well-known/probing.txt` | Network measurement description and contacts. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/probing.txt.md) |
| `/.well-known/related-website-set.json` | Related Website Set primary or member file (deprecated). | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/related-website-set.json.md) |
| `/.well-known/repute-template` | URI templates for reputation queries. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/repute-template.md) |
| `/.well-known/security.txt` | Vulnerability disclosure contacts and policy. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/security.txt.md) |
| `/.well-known/stun-key` | STUN key delivery over mutually authenticated HTTPS. | L3 | C0 | Dynamic, External | Route options | [Guide](docs/standards/stun-key.md) |
| `/.well-known/tdmrep.json` | Text and data mining reservation rules. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/tdmrep.json.md) |
| `/.well-known/tpcd/grace-period.json` | Cookie grace period opt-out file (deprecated). | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/tpcd.md) |
| `/.well-known/trust.txt` | JournalList publisher affiliations and disclosures. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/trust.txt.md) |

### Authentication and identity

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/atproto-did` | AT Protocol handle to DID mapping. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/atproto-did.md) |
| `/.well-known/did-configuration.json` | Domain linkage credentials for decentralized identifiers. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/did-configuration.json.md) |
| `/.well-known/did.json` | Domain-level did:web identity document. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/did.json.md) |
| `/.well-known/genid/{id}` | RDF Skolem IRI lookup for replaced blank nodes. | L3 | C0 | Dynamic, Redirect, External | Route options | [Guide](docs/standards/genid.md) |
| `/.well-known/gnap-as-rs` | GNAP authorization server discovery for resource servers. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/gnap-as-rs.md) |
| `/.well-known/hoba/{operation}` | Origin-bound authentication with application-managed keys and challenges. | L3 | C0 | Dynamic, Redirect, External | Route options | [Guide](docs/standards/hoba.md) |
| `/.well-known/idp-proxy/{protocol}` | Application JavaScript for WebRTC identity providers. | L3 | C0 | Dynamic, Redirect, External | Route options | [Guide](docs/standards/idp-proxy.md) |
| `/.well-known/jwks.json` | Public JSON Web Key Set at a conventional path. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/jwks.json.md) |
| `/.well-known/jwt-vc-issuer` | SD-JWT VC issuer metadata and public key discovery. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/jwt-vc-issuer.md) |
| `/.well-known/nfv-oauth-server-configuration` | ETSI NFV OAuth server metadata. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/nfv-oauth-server-configuration.md) |
| `/.well-known/ni/{algorithm}/{digest}` | Retrieval of public objects by digest. | L3 | C0 | Dynamic, Redirect, External | Route options | [Guide](docs/standards/ni.md) |
| `/.well-known/nostr.json` | Nostr names, public keys and relay hints with browser CORS. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/nostr.json.md) |
| `/.well-known/oauth-authorization-server` | OAuth authorization server metadata. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/oauth-authorization-server.md) |
| `/.well-known/oauth-protected-resource` | OAuth protected resource metadata. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/oauth-protected-resource.md) |
| `/.well-known/openid-configuration` | OpenID Connect provider discovery. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/openid-configuration.md) |
| `/.well-known/openid-federation` | Supplied OpenID Federation Entity Configuration JWT. | L1 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/openid-federation.md) |
| `/.well-known/private-token-issuer-directory` | Privacy Pass issuer request URL and public token keys. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/private-token-issuer-directory.md) |
| `/.well-known/ssf-configuration` | Shared Signals Framework transmitter metadata. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/ssf-configuration.md) |
| `/.well-known/uma2-configuration` | UMA 2.0 authorization server metadata. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/uma2-configuration.md) |
| `/.well-known/webauthn` | Related origins for a WebAuthn relying party ID. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/webauthn.md) |

### Mobile applications

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/apple-app-site-association` | Apple Universal Links and other Associated Domains relationships. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/apple-app-site-association.md) |
| `/.well-known/assetlinks.json` | Digital Asset Links for Android apps and websites. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/assetlinks.json.md) |

### Domain verification

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/acme-challenge/{token}` | ACME HTTP-01 key authorization lookup. | L3 | C0 | Dynamic, Redirect, External | Route options | [Guide](docs/standards/acme-challenge.md) |
| `/.well-known/apple-developer-merchantid-domain-association` | Apple Pay Web Merchant Registration API proof. | L1 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/apple-developer-merchantid-domain-association.md) |
| `/.well-known/apple-developer-merchantid-domain-association.txt` | Apple Pay merchant portal proof. | L1 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/apple-developer-merchantid-domain-association.txt.md) |
| `/.well-known/appspecific/{name}` | Application files named by reverse DNS. | L3 | C0 | Dynamic, Redirect, External | Route options | [Guide](docs/standards/appspecific.md) |
| `/.well-known/microsoft-identity-association.json` | Microsoft Entra publisher domain association. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/microsoft-identity-association.json.md) |
| `/.well-known/tor-relay/ed25519-master-pubkey.txt` | Tor relay Ed25519 public master keys. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/tor-relay.md) |
| `/.well-known/tor-relay/rsa-fingerprint.txt` | Tor relay RSA fingerprints. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/tor-relay.md) |
| `/.well-known/pki-validation/{filename}` | Domain control proofs for certificate authorities. | L3 | C0 | Dynamic, Redirect, External | Route options | [Guide](docs/standards/pki-validation.md) |

### Email and messaging

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/matrix/client` | Matrix client discovery with browser CORS and OPTIONS. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/matrix-client.md) |
| `/.well-known/mta-sts.txt` | SMTP transport security policy. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/mta-sts.txt.md) |

### Calendars and contacts

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/caldav` | CalDAV service URL discovery. | L3 | C0 | Redirect, External | Route options | [Guide](docs/standards/caldav.md) |
| `/.well-known/carddav` | CardDAV service URL discovery. | L3 | C0 | Redirect, External | Route options | [Guide](docs/standards/carddav.md) |

### Federation

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/matrix/server` | Matrix federation server delegation with a 24-hour publication cache. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/matrix-server.md) |
| `/.well-known/nodeinfo` | Links to NodeInfo 2.1 server metadata. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/nodeinfo.md) |
| `/.well-known/webfinger` | Public resource descriptors looked up by URI. | L3 | C0 | Dynamic, External | Route options | [Guide](docs/standards/webfinger.md) |

### APIs and artificial intelligence

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/agent-card.json` | Agent-to-Agent discovery metadata. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/agent-card.json.md) |
| `/.well-known/api-catalog` | JSON Linkset with a catalog Link on GET and HEAD in dynamic and generated Apache/Nginx hosting. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/api-catalog.md) |
| `/.well-known/ashrae` | BACnet/WS server discovery. | L0 | C0 | External | — | [Guide](docs/standards/ashrae.md) |
| `/.well-known/coap` | CoAP over WebSockets. | L0 | C0 | External | — | [Guide](docs/standards/coap.md) |
| `/.well-known/csvm` | Ordered URI templates for CSV metadata discovery. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/csvm.md) |
| `/.well-known/cyclic-trigger/go` | Parameterless activation of an application workload. | L3 | C0 | Dynamic, External | Route options | [Guide](docs/standards/cyclic-trigger.md) |
| `/.well-known/ic-domains` | Custom domains for an Internet Computer canister. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/ic-domains.md) |
| `/.well-known/looking-glass/v1/{command}` | Application-provided network diagnostics in JSend JSON. | L3 | C0 | Dynamic, Redirect, External | Route options | [Guide](docs/standards/looking-glass.md) |
| `/.well-known/masque` | External UDP and IP proxy over HTTP Datagrams. | L0 | C0 | External | — | [Guide](docs/standards/masque.md) |
| `/.well-known/mercure` | External hub for Server-Sent Events and publications. | L0 | C0 | External | — | [Guide](docs/standards/mercure.md) |
| `/.well-known/open-resource-discovery` | ORD document locations and access strategies. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/open-resource-discovery.md) |
| `/.well-known/rd` | CoRE Resource Directory simple registration over CoAP. | L0 | C0 | External | — | [Guide](docs/standards/rd.md) |
| `/.well-known/terraform.json` | Terraform remote service discovery and login metadata. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/terraform.json.md) |
| `/.well-known/thread` | External Thread service. The format is not validated. | L0 | C0 | External | — | [Guide](docs/standards/thread.md) |
| `/.well-known/traffic-advice` | Traffic advice for prefetch proxies and other agents. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/traffic-advice.md) |

### Open source and funding

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/funding-manifest-urls` | Links to project funding manifests. | L2 | C0 | Static, Dynamic, External | Fields | [Guide](docs/standards/funding-manifest-urls.md) |

### Legacy and catalog-only resources

| URI | Purpose | Core level | Consumer level | Publication | Authoring | Guide |
| --- | --- | --- | --- | --- | --- | --- |
| `/.well-known/apple-developer-domain-association.txt` | Legacy Sign in with Apple association filename. | L0 | C0 | Catalog only | — | [Guide](docs/standards/apple-developer-domain-association.txt.md) |

<!-- END GENERATED STANDARD CATALOG -->

## Installation without Flex

Linux is the target platform for 0.2.0. CI runs PHP 8.3–8.6 with the lowest
and latest allowed dependencies. Symfony 8.1 and 8.2 require PHP 8.4 or later.
Native Windows and macOS compatibility remains unverified.
Automated Flex recipe installation is not available yet.
Install the bundle with Composer. Core 0.2.x is installed as a dependency.

```sh
composer require alianet/well-known-bundle:^0.2.0
```

Add the following entry to the array in `config/bundles.php`:

```php
Alianet\WellKnownBundle\WellKnownBundle::class => ['all' => true],
```

The bundle works with an empty `config/packages/well_known.yaml`:

```yaml
well_known: {}
```

Add the route import below when you enable HTTP endpoints. Clear the cache
for each deployed environment and run `php bin/console well-known:status`.
Use `php bin/console debug:router` to confirm that enabled HTTP routes are
registered.

To remove the bundle, delete its entry from `config/bundles.php` and remove
`config/packages/well_known.yaml`, `config/routes/well_known.yaml` and any other
application configuration referencing its services. Run
`composer remove alianet/well-known-bundle` and clear each deployed environment's
cache. Verify that the application boots and its own routes still work. Review
and remove any published static files separately using the publication manifest.

## Configuration

Create `config/packages/well_known.yaml` in your application.

```yaml
well_known:
    origin: '%env(WELL_KNOWN_ORIGIN)%'
    output_directory: '%kernel.project_dir%/public'
    state_directory: '%kernel.project_dir%/var/well-known'
    endpoints:
        security.txt:
            enabled: false
            fields:
                contact: ['mailto:security@example.com']
                expires: '2027-06-01T00:00:00Z'
        change-password:
            enabled: '%env(bool:WELL_KNOWN_PASSWORD_DISCOVERY)%'
            mode: redirect
            route: app_account_change_password
    hosts:
        accounts.example.com:
            endpoints:
                change-password:
                    enabled: false
                    mode: redirect
                    location: /account/password
                webfinger:
                    enabled: false
                    mode: dynamic
                    provider: app.accounts.webfinger
```

Set `WELL_KNOWN_ORIGIN` to a canonical HTTPS origin such as
`https://www.example.com` and start with `WELL_KNOWN_PASSWORD_DISCOVERY=0`.
Use Symfony's `bool:` processor for environment-backed flags. Keep `mode`
and host map keys literal. The entire `well_known` section can be omitted.
All endpoints default to `enabled: false`. When you omit `mode`, the bundle
uses the first managed mode in the Core catalog. Documents default to
`static`, WebFinger to `dynamic`, and `change-password`, `caldav` and
`carddav` to `redirect`. For example, `change-password: { enabled: false }`
needs no target until enabled. IDs without a managed mode fall back to
`static` while disabled. Specify `external` for unmanaged resources.

| Option | Applies to | Meaning |
| --- | --- | --- |
| `origin` | Root | Configured public origin for root endpoints. Required when defining root endpoints or an output directory. |
| `validation_profile` | Root | `strict` (default), `development` or `testing`. Applies Core publication policy to static, dynamic and redirect modes in all scopes. |
| `hosts` | Root | Independent scopes keyed by lowercase DNS hostname. Each maps to its own HTTPS origin. Each scope must have a distinct scheme, host and effective port. |
| `output_directory` | Root and host | Optional static destination passed to the caller. Configure a separate destination for each independently published domain. |
| `state_directory` | Root and host | Private directory for the static publication manifest and lock. Required by `generate` and `doctor` for each active static target. |
| `endpoints` | Root and host | Endpoint ID mapped to publication settings. Host scopes use only their own settings. |
| `fields` | Static and dynamic discovery documents | Core document fields, preserving their names and values. Core validates them when building a static publication plan or a dynamic endpoint. |
| `route` or `location` | Redirect | One target for an enabled redirect. A named Symfony route must generate a root-relative path on the configured origin without supplied route parameters. Literal locations follow the core redirect policy. |
| `provider` | Dynamic WebFinger | ID of the tenant-specific WebFinger service. |
| `homeserver`, `identity_server` | Dynamic Matrix client | Homeserver URL and optional identity server URL. |
| `server` | Dynamic Matrix server | Server name with optional port. |

Use `mode: external` for resources managed outside the bundle. This mode
takes only `enabled` and `mode` and contributes no publication or endpoint.
Custom IDs are allowed. For external or disabled entries, `status`, `validate`
and `doctor` report `unknown_resource_id` if neither the Core catalog nor the
offline registry contains the exact ID. These warnings fail `validate --strict`
and `doctor --strict`. Enabled managed entries require a supported ID and mode.

Register WebFinger services implementing
`Alianet\WellKnown\Http\WebFingerProvider` with Symfony autoconfiguration
or tag them explicitly with `well_known.webfinger_provider`. Set `provider`
to the tagged service ID in each host scope. Give each tenant a provider
whose lookup is limited to that tenant's public records.

Inject `Alianet\WellKnownBundle\Configuration\ConfiguredPublications` into
a service to read normalized settings. `staticPublications()` returns
core document configurations and destination directories indexed by origin.
`createResolver()` builds the core HTTP resolver from configured origins.
Calling these methods validates their respective configuration. Applications
supply the trusted origin when calling the resolver. Route names are resolved
against the configured host with its configured scheme and port, rooted at `/`.

## Offline authoring metadata

`Alianet\WellKnownBundle\Configuration\AuthoringOptions::schema()` exposes the Core authoring catalog and the Bundle's endpoint options. Use Core document schemas under `fields` for static and supported dynamic documents. Dynamic Matrix endpoints accept either the same `fields` mapping as static publication or the existing inline options. Mixing both forms is an error. WebFinger requires a tagged provider service ID. Use `defaultModesById` for resource-specific defaults and `defaultMode` as the fallback. Redirect endpoints take a `route` or `location`. External ownership carries no managed publication fields.

The overlay's version describes the Bundle metadata contract independently of the embedded Core version. Version 1 consumers should allow additive metadata and pin the package versions for reproducible exports. The Symfony tree processes application configuration, and the Bundle validation command evaluates the configured publication modes with Core. Service resolution and routing depend on the application.

## Development and test environments

Add environment overrides in `config/packages/well_known.yaml`:

```yaml
well_known:
    origin: '%env(WELL_KNOWN_ORIGIN)%'

when@dev:
    well_known:
        validation_profile: development

when@test:
    well_known:
        validation_profile: testing
```

Set `WELL_KNOWN_ORIGIN=http://localhost:8085` in the relevant environment.
Enable and configure only the endpoints needed for the preview. Apple
Associated Domains supports static and dynamic previews. GPC supports static and dynamic
previews. An accepted preview can still fail production publication checks.
A local-only application can use the local origin directly. The Flex recipe
leaves endpoints disabled and relies on the strict default.

## HTTP routing

To serve active dynamic and redirect endpoints, add `config/routes/well_known.yaml`:

```yaml
well_known:
    resource: .
    type: well_known
```

The loader adds concrete, host-constrained routes at the lowest Symfony
priority so application routes can take precedence. Static and external
resources stay outside the bundle's routing. Leave ACME paths under the
control of your ACME client or application.

Serve routes at the root of each configured public origin. When a reverse
proxy terminates TLS, configure Symfony's `framework.trusted_proxies` and
`framework.trusted_headers` so Symfony sees the original public scheme, host
and port. Trust only proxies that overwrite client-supplied forwarding
headers. Use `framework.trusted_hosts` for the application's accepted hostnames.
Core selects an endpoint by the full configured origin and exact request path.
The configured public origin remains authoritative for document metadata.
Core controls methods, HEAD, CORS and discovery path variants.

The top-level `origin` accepts a complete HTTP(S) origin. Each `hosts` key
is an HTTPS authority (hostname or bracketed IP, with optional port).
Equivalent IPv6 spellings and explicit default ports count as duplicate
scopes even for static-only configuration. IPv6 routes accept bracketed address
spellings only on explicitly configured paths; Core resolves the normalized
address, scheme and effective port before serving a response. Unknown origins
and disabled endpoints return 404. DNS and IPv4 routes retain literal host
constraints. Symfony `trusted_hosts` patterns remain an independent operator
allowlist and must permit the spellings accepted from clients or trusted proxies.

Set route-affecting configuration and environment variables before warming
the routing cache. Rebuild the cache after changing origins, endpoint flags,
or discovery identifiers. Named redirect targets are checked when the HTTP
resolver is created, after Symfony has loaded the route collection.

Use `bin/console config:dump-reference well_known` in a Symfony application
to inspect the configuration tree.

## Console

Run these commands from the Symfony application.

| Command | Behavior |
| --- | --- |
| `bin/console well-known:list` | Reports IANA coverage and missing suffixes, then lists concrete Core IDs, base paths and modes including external ownership. |
| `bin/console well-known:describe matrix/client` | Shows the resource profile, specification and registry information. An exact registry suffix such as `matrix` also works. |
| `bin/console well-known:status` | Lists configured endpoints by origin, publication mode and enabled flag. |
| `bin/console well-known:validate` | Assesses enabled Core-managed publications in their configured modes. Add `--strict` to fail on warnings. |
| `bin/console well-known:doctor` | Assesses enabled publications and previews pending static writes. Reports unsafe targets and ownership conflicts. Add `--strict` to fail on warnings. |
| `bin/console well-known:generate --dry-run` | Previews static writes using the core manifest. |
| `bin/console well-known:generate` | Applies static writes using the core manifest. |
| `bin/console well-known:generate --check` | Reads the full manifest diff without writing. Returns 1 for pending writes, stale files or conflicts and 0 when current. |
| `bin/console well-known:clean --dry-run` | Previews obsolete manifest entries and reports ownership conflicts. |
| `bin/console well-known:clean` | Removes obsolete, unchanged generator-owned files and forgets missing stale files. |

Core publication assessment reports warnings in both local preview profiles
and keeps production readiness unverified. Disabled endpoints and external
ownership are outside assessment. WebFinger validation checks that the
tagged service is registered without constructing it or invoking lookups.
The runtime resolver checks the service type when loading the endpoint.
Matrix routes validate the configured discovery document fields, and
redirect routes validate the resolved target.

For each origin with enabled static publications, set `output_directory` and
`state_directory` to existing canonical absolute directories. Keep state outside
all participating public roots. Give each origin its own output root and state
directory. Keep the state directory across deployments because its manifest
records file ownership. Generation preserves unmanaged files and leaves
retired documents for explicit cleanup. Each origin has its own publication
lock and manifest. A filesystem failure during generation can leave earlier
writes in place.

Keep both directories configured for `--check` and `clean` even after
disabling the last static endpoint. Preview cleanup before transferring a
path to external ownership. A previously generated file that still matches
its manifest hash remains eligible for cleanup until the manifest entry
is retired. The generator refuses to remove manually edited files.

The Symfony commands run from the application's configuration. You can install
`alianet/well-known-cli` separately to run `vendor/bin/well-known` for standalone
workflows.

## Deployment check

After setting production configuration, run these commands from the Symfony
application:

```sh
APP_ENV=prod APP_DEBUG=0 bin/console well-known:validate
APP_ENV=prod APP_DEBUG=0 bin/console well-known:doctor
APP_ENV=prod APP_DEBUG=0 bin/console cache:clear
APP_ENV=prod APP_DEBUG=0 bin/console debug:router
```

For the password discovery example above, enable the endpoint only after
the application password route works on the configured origin. Check that
`GET /.well-known/change-password` on that HTTPS origin returns a redirect
with the intended `Location`, and that a second host with the endpoint
disabled has no bundle route for that path. If your application is behind a
proxy, run these checks through the public entry point.

The bundle uses the HTTP and static publication profiles implemented by the
installed core version. Consult that version's protocol documentation for
source specifications, requirements and supported behavior before enabling an
endpoint.

## Flex recipe draft

The candidate recipe lives under
[`docs/flex/`](docs/flex/). It registers the bundle and copies an empty
configuration. Use the manual instructions above to install today.

## Development

Normal qualification uses `composer update`, `composer qa` and `composer audit`
with released Core from Packagist. For explicit workspace development only, use
a temporary Composer home with a path repository to `../well-known`, version
`0.2.x-dev`, and a separate lock/vendor tree. This does not qualify a release.

### Docker QA

Run these commands from this package directory. The default Docker workflow
resolves released Core from Packagist. Use separate copies for each PHP runtime;
do not share lock files or vendor trees across incompatible platforms.

```sh
tools/test-php-version 8.3 --install-only
tools/test-php-version 8.3
tools/test-php-versions
```

`--install-only` leaves `vendor/` and `composer.lock` in the package directory
for local use and IDE indexing. The command without the flag installs the
dependencies and runs `composer qa`. Use an independent working copy for each runtime resolution.

`tools/test-php-versions` runs QA for each version listed in `tools/php-versions`. With local dependencies installed, run `composer phpstan`,
`composer phpcs` or `composer cs-check` for individual checks. Use `composer cs-fix`
to apply formatting fixes.

### Operator configuration trust boundary

The extension receives PHP arrays after Symfony/application configuration loading;
it does not read or parse raw JSON/YAML and cannot impose a pre-read byte budget
or detect duplicate source keys that an upstream loader has discarded. Keep
Symfony configuration, imports, service definitions and PHP configuration under
operator control. Never feed public uploads into container configuration loading.
Applications accepting untrusted data need a separately bounded parser before
this boundary. CLI file-loader limits apply only to CLI configuration files;
they do not constitute a Bundle input sandbox or change Symfony's merge semantics.

## QA tools

The Bundle uses the same QA tools and Composer QA sequence as Core: PHPUnit,
PHPStan at maximum level with strict rules, PHPCS (PHPCompatibility and Slevomat),
and PHP CS Fixer. Run `composer qa` and `composer audit`.

CI generates Clover coverage with PCOV on PHP 8.3 (latest dependencies).
It uploads the report to Codecov using the `CODECOV_TOKEN` Actions secret.
Uploads are skipped for fork pull requests and Dependabot runs; upload errors fail CI.

## Project policies

See [contributing](CONTRIBUTING.md), the [security policy](SECURITY.md),
and the [changelog](CHANGELOG.md).

## License

Owner-controlled code and documentation are licensed under the [MIT License](LICENSE).
Third-party material retains its original copyright and license terms.

## Application service routes

Implement `Alianet\WellKnown\Http\ServiceProvider`.
Enable Symfony autoconfiguration or add the `well_known.service` tag explicitly.
Select IDs in the scope that owns the service.

```yaml
well_known:
    origin: https://one.example
    services: [App\Discovery\FirstProvider]
    hosts:
        two.example:
            services: [App\Discovery\SecondProvider]
```

Tagging alone publishes nothing. Keep definitions deterministic and safe to
load during route cache warmup. Rebuild the cache after changing a definition.
The loader imports explicit paths with Symfony placeholders. Core validates the
raw path, scheme, host and port and reads at most one byte beyond the configured
limit. Configure matching limits at the web server and PHP layer. Keep providers
stateless and avoid logging request headers or bodies. The WebFinger provider
tag and endpoint settings are independent. Service bindings are outside the
document catalog and static generation commands.
