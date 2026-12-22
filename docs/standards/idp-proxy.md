# WebRTC identity provider proxy

Path `/.well-known/idp-proxy/{protocol}` is disabled by default.
[RFC 8827 §7.5](https://www.rfc-editor.org/rfc/rfc8827.html#section-7.5)
requires HTTPS. HTTP in development and testing is for local checks only.
The RFC specifies no HTTP method list, MIME type or entry document fields.
This profile uses GET and HEAD with `text/javascript`. No files are generated.

Omitting `protocols` selects only `default`. An explicit empty string selects
the trailing slash. Supply 1–64 unique case-sensitive names, each up to 255
ASCII letters, digits or `._~-` characters. A single dot, consecutive dots,
escapes, slashes and backslashes are rejected. This is a restricted subset
of opaque RFC protocols. Queries do not select scripts. Fragments stay local
to the browser. Never interpolate request data into executable code.

Install compatible Core, import the bundle routes and implement
`Alianet\WellKnown\Http\IdpProxyHandler`. Enable after reviewing the script.

```yaml
services:
    app.idp:
        class: App\IdentityProxy
        tags: ['well_known.service']

well_known:
    origin: https://idp.example
    endpoints:
        idp-proxy: {enabled: false, mode: dynamic, provider: app.idp, protocols: [default]}
```

Autoconfiguration adds the tag automatically. In dynamic mode return
trusted JavaScript for the supplied origin and configured protocol or
null for 404. Core limits UTF-8 scripts to 1 MiB and sets no-store and nosniff.

Use `{enabled: true, mode: redirect, location: 'https://scripts.example/idp.js'}`
for a fixed 307 without forwarding the request query. The same optional
protocol list applies. Trust the destination to execute IdP code and keep
every redirect on HTTPS. Use `{enabled: true, mode: external}` to register
no routes. Static mode is unsupported.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/idp-proxy.md)
for browser origin checks and application responsibilities.
