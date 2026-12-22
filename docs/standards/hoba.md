# HTTP Origin-Bound Authentication (HOBA)

Path `/.well-known/hoba/{operation}` is disabled by default. [RFC 7486 §6](https://www.rfc-editor.org/rfc/rfc7486.html#section-6)
defines three HOBA-http POST operations. Strict requires HTTPS. Local HTTP
in development and testing does not satisfy the RFC. No files are generated.

Install Core with HOBA support and import the bundle routes. Implement
`Alianet\WellKnown\Http\HobaHandler` and enable the endpoint when ready.

```yaml
services:
    app.hoba:
        class: App\Authentication
        tags: ['well_known.service']

well_known:
    origin: https://auth.example
    endpoints:
        hoba: {enabled: false, mode: dynamic, provider: app.hoba}
```

With autoconfiguration the handler receives the tag automatically.
In dynamic mode verify public keys and signatures in the application,
bind credentials to the public origin and issue a fresh challenge per
request. Avoid logging request data and disable caching at every layer.
The handler receives register, logout and getchal operations.

Use `{enabled: true, mode: redirect, location: /auth}` for a 307 to
`/auth/{operation}` on the same origin. The query is discarded.
Use `{enabled: true, mode: external}` to leave all three routes to
another server. Static mode is unsupported.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/hoba.md)
for request limits, response conventions and application responsibilities.
