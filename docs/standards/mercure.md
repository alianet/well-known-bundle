# Mercure hub

Declare ownership in `config/packages/well_known.yaml`.

```yaml
well_known:
  origin: https://example.org
  endpoints:
    mercure:
      enabled: false
      mode: external
```

Enable for the intended host and run `bin/console well-known:validate`.
Strict requires HTTPS. Local HTTP in development or testing still fails
strict transport checks. Omit providers, locations and document fields.

The bundle creates no file or Symfony route. Static, dynamic and redirect
modes cannot serve the long-lived subscription stream. Forward the exact
`/.well-known/mercure` path to an external hub for GET subscriptions,
POST publications and preflights. Leave CORS to the hub, disable buffering
and query logging, and keep tokens out of URLs.
See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/mercure.md).
