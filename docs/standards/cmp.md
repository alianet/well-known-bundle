# Certificate management over HTTP

Path `/.well-known/cmp` accepts POST with one DER PKIMessage as
`application/pkixcmp`. Disabled by default. No static file is generated.

Install Core with CMP support and import the bundle routes. Implement
`Alianet\WellKnown\Http\CmpHandler` in your application.

```yaml
services:
    app.cmp:
        class: App\CertificateManager
        tags: ['well_known.service']

well_known:
    origin: https://ca.example
    endpoints:
        cmp: { enabled: false, mode: dynamic, provider: app.cmp, profiles: [devices] }
```

Enable only when ready. Autoconfiguration also applies the tag.
Each origin gets the base and ten operation routes plus the same set
under `/p/{name}` for each listed profile. Unknown profiles return 404.
The handler receives opaque bytes and must authenticate the caller,
validate DER and authorize the requested profile and operation. Return
a headerless EndpointResult with a binary reply. Keep bodies out of logs
and profilers. Limit requests to 1 MiB before PHP. Prefer authenticated
HTTPS even though HTTP is permitted in all validation profiles.

For redirect, replace provider with `location: https://other-ca.example`
and set mode to redirect. A 307 retains the path and drops the query.
Use only trusted destinations and avoid loops. For CoAP or a separate
server use `{ enabled: true, mode: external }` without other options.
External mode creates no Symfony routes. Static mode is unsupported.

[Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/cmp.md)
and [RFC 9811](https://www.rfc-editor.org/rfc/rfc9811.html#section-3).
