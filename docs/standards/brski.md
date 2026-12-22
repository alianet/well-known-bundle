# Device bootstrapping with BRSKI

Path `/.well-known/brski/{operation}` routes device onboarding requests to an application that makes voucher decisions.

Use a Core version with BRSKI support. Import the bundle routes and
implement `Alianet\WellKnown\Http\BrskiHandler` in your application.

```yaml
services:
    App\Onboarding:
        tags: ['well_known.service']

well_known:
    origin: https://registrar.example
    endpoints:
        brski: { enabled: false, mode: dynamic, provider: App\Onboarding }
```

Set enabled to true when the handler is ready. Autoconfiguration also applies the tag.
Dynamic mode creates twelve exact routes. Authorize the peer and role for
each operation. Authenticate the TLS session using trusted server data,
never a client-supplied header. Keep request bodies out of logs and profilers.
Set limits before PHP buffers input. Core limits messages to 1 MiB.
Strict requires HTTPS. Local development and testing can use HTTP.

For a pledge-facing redirect replace the brski settings with
`{ enabled: true, mode: redirect, location: https://other.example }`.
Only POST requestvoucher is redirected (307). Prevent chains and trust the
target with the voucher request. With `{ enabled: true, mode: external }`
the application owns all paths outside the bundle. No mode generates a file.

[Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/brski.md)
