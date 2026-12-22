# HTTP opportunistic encryption

[RFC 8164 §2.3](https://www.rfc-editor.org/rfc/rfc8164.html#section-2.3) is
[Historic](https://datatracker.ietf.org/doc/status-change-http-experiments-to-historic/).
IANA marks this registration obsoleted. Use it only for legacy deployments.
Validation reports `deprecated_registration` and allows publication.

Path `/.well-known/http-opportunistic`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/http-opportunistic.md) for origin rules and transport requirements.

In `config/packages/well_known.yaml`, set the logical HTTP origin. Replace
the example before enabling the endpoint.

```yaml
well_known:
  origin: http://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    http-opportunistic:
      enabled: false
      mode: static
      fields:
        origins: ['http://example.com']
```

- For `static`, create both directories, then run `bin/console well-known:generate`.
  Configure the static server to send `application/json` and `Cache-Control: public, max-age=300`.
- For `dynamic`, change the mode and keep the fields. Forward the logical HTTP
  origin from a trusted alternative service that authenticates the connection.
- For `external`, remove `fields`. The external owner manages the response.
  Symfony creates no route or file. Redirect mode is unsupported.

Run `bin/console well-known:validate` and `bin/console well-known:doctor`.
Both report the warning in all three modes. Add `--strict` to fail on it.
