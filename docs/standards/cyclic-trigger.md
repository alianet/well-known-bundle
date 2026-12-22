# Cyclic trigger

Path `/.well-known/cyclic-trigger/go` accepts POST with exactly `{}` as
`application/json`. Disabled by default. No static file is generated.

Implement `Alianet\WellKnown\Http\CyclicTriggerHandler` in your application.
Register the service with the `well_known.service` tag or use autoconfiguration.

```yaml
well_known:
    origin: https://jobs.example
    endpoints:
        cyclic-trigger: { enabled: false, mode: dynamic, provider: app.trigger }
```

Set enabled to true after configuring authentication and rate limits.
The handler receives a normalized origin including the port. Decide when
to run work and prevent overlapping jobs. A thrown exception produces
HTTP 200 with a sanitized JSON `fault`. Success returns 200 with `{}`.
Use `{ enabled: true, mode: external }` for a separate receiver without a
Symfony route. Static and redirect modes are unsupported.

[SmartStandards contract](https://github.com/SmartStandards/.well-known.cyclic-trigger)

[Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/cyclic-trigger.md)
