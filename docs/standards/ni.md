# Named information

Path `/.well-known/ni/{algorithm}/{digest}` retrieves a public object by its digest.
The service is disabled by default and creates no static file.

Install Core supporting [RFC 6920](https://www.rfc-editor.org/rfc/rfc6920.html#section-4)
and import the bundle routes. Implement `Alianet\WellKnown\Http\NiHandler`
and enable the endpoint when ready.

```yaml
services:
    app.ni:
        class: App\ObjectLookup
        tags: ['well_known.service']

well_known:
    origin: https://data.example
    endpoints:
        ni: {enabled: false, mode: dynamic, provider: app.ni}
```

GET and HEAD on `/.well-known/ni/{algorithm}/{digest}` use the trusted origin
and both path segments. Return a public NiObject (at most 1 MiB), a safe
redirect URL or null for 404. Core verifies raw bytes even on HEAD.
See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/ni.md)
for algorithms, media types and ct handling. Prefer HTTPS in all profiles.

With `{enabled: true, mode: redirect, location: /objects}`, Core issues
307 to `/objects/{algorithm}/{digest}` without copying query parameters.
Use a query-free local path or HTTPS DNS URL. The client must verify
the final bytes. Use `{enabled: true, mode: external}` for an external
owner without a local route. Static generation is unsupported.
