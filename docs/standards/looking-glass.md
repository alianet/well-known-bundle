# Looking Glass v1

Path `/.well-known/looking-glass/v1/{command}` is disabled by default.
[RFC 8522 §§2–3, 6](https://www.rfc-editor.org/rfc/rfc8522.html#section-2)
defines stateless HTTPS GET calls. There is no index or static document.

Install Core with Looking Glass support, import the bundle routes and
implement `Alianet\WellKnown\Http\LookingGlassHandler` in your application.
Enable the endpoint only after setting up authorization and rate limits.

```yaml
services:
    app.lg:
        class: App\Diagnostics
        tags: ['well_known.service']

well_known:
    origin: https://lg.example
    endpoints:
        looking-glass: {enabled: false, mode: dynamic, provider: app.lg}
```

Autoconfiguration adds the tag automatically. Dynamic mode passes the
trusted origin, recognized command and validated parameters to the handler.
Return a JSend array as shown in the
[Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/looking-glass.md).
Validate targets against local policy and use structured APIs. Never build
shell commands from arguments. HEAD calls the handler without sending a
response body. Enforce independent time limits and redact diagnostic output.

Use `{enabled: true, mode: redirect, location: /diagnostics}` for a 307 to
the same origin with the version, command and checked parameters appended.
Use `{enabled: true, mode: external}` to leave the namespace to the operator.
Static mode is unavailable. Development and testing allow local HTTP outside
strict compliance.
