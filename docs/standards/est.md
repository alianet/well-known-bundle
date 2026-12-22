# Enrollment over Secure Transport

Path `/.well-known/est/{operation}` handles certificate enrollment over HTTPS.
An optional CA label precedes the operation. Disabled by default. No static file is generated.

Install Core with EST support and import the bundle routes. Implement
`Alianet\WellKnown\Http\EstHandler` in your application.

```yaml
services:
    app.est:
        class: App\Enrollment
        tags: ['well_known.service']

well_known:
    origin: https://ca.example
    endpoints:
        est: {enabled: false, mode: dynamic, provider: app.est, labels: [devices]}
```

Enable only after configuring TLS, request limits and client authentication.
The handler receives the request context, nullable CA label and operation.
Authorization headers are sensitive. Disable request dumps, profilers and
body logging. Verify the client certificate through a trusted transport.
Return base64 DER for 200. Core supplies the type for cacerts, csrattrs,
simpleenroll and simplereenroll. Both default and labeled paths are registered.

For 307 delegation use `{enabled: true, mode: redirect, location: https://other.example, labels: [devices]}`.
Only use clients that confirm cross-origin POST, reauthenticate and renew
channel binding. Use `{enabled: true, mode: external}` for a separate server
including EST over CoAP. External creates no routes. Static mode is unsupported.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/est.md) for wire formats, limits and security requirements.
