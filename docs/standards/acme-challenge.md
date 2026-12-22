# ACME HTTP-01

Path `/.well-known/acme-challenge/{token}` serves a short-lived key authorization supplied by the ACME client.

Use Core with HTTP-01 support. Register an implementation of
`Alianet\WellKnown\Http\AcmeChallengeStore` as `app.acme` with the
`well_known.service` tag or enable autoconfiguration. Import the bundle
routes and enable the endpoint only after provisioning a tenant-aware store.

```yaml
well_known:
    origin: http://example.org
    endpoints:
        acme-challenge:
            enabled: false
            mode: dynamic
            provider: app.acme
```

Serve the initial request on port 80. Index stored responses by normalized
origin and exact token. Remove each response when validation finishes.
For delegation replace provider and mode with `mode: redirect` and
`location: 'https://validation.example'`. Choose a separate trusted
origin per tenant. Core appends the token path. For an existing handler use
`mode: external` alone with enabled true. This adds no route or file.
Static mode is unsupported. Disable request and response capture in
proxies, access logs, application middleware and profilers for this path.

[Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/acme-challenge.md)
