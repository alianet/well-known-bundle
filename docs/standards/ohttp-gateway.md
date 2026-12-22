# Oblivious HTTP gateway

Path `/.well-known/ohttp-gateway` is disabled by default. No static file is created.
Use HTTPS on the target host. Development and testing allow local HTTP.

Import the bundle routes. Implement `Alianet\WellKnown\Http\OhttpGatewayHandler`
with application-managed keys and enable the endpoint when ready.

```yaml
services:
    app.ohttp:
        class: App\Gateway
        tags: ['well_known.service']

well_known:
    origin: https://data.example
    endpoints:
        ohttp-gateway: {enabled: false, mode: dynamic, provider: app.ohttp}
```

Serve consistent public configurations for GET/HEAD with Accept
`application/ohttp-keys`. POST carries `message/ohttp-req`. Return an
encapsulated response for Core to serve as `message/ohttp-res`.
Keep private keys out of YAML. Enforce the 1 MiB limit and reject Expect
at the edge. Preserve no-store on all responses.

Use `{enabled: true, mode: redirect, location: /gateway}` for a 307 to a
fixed local path or HTTPS URL without query parameters. Use
`{enabled: true, mode: external}` to leave the path to another owner.
Static mode is unsupported. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/ohttp-gateway.md)
for [RFC 9540](https://www.rfc-editor.org/rfc/rfc9540.html#section-5)
and [RFC 9458](https://www.rfc-editor.org/rfc/rfc9458.html#section-5) responsibilities.
