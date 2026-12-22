# Manufacturer Usage Description (MUD)

Core serves only `/.well-known/mud` for legacy deployments. The endpoint starts
disabled. Validation reports `deprecated_registration` and permits publication.

Path `/.well-known/mud`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/mud.md)
for the registration history and limits. Supply a reviewed UTF-8 JSON object
of at most 256 KiB as `content`. Choose `application/mud+json` or `application/json`
explicitly. Replace the empty example before enabling it. The operator validates
the MUD model and signatures. Use HTTPS in strict mode.

In `config/packages/well_known.yaml`, quote JSON or use a literal block
with the intended trailing newline.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    mud:
      enabled: false
      mode: static
      fields:
        mediaType: application/mud+json
        content: '{}'
```

- In `static`, create both directories, run `bin/console well-known:generate`
  and configure the server to send the chosen type and `Cache-Control: no-store`.
- In `dynamic`, keep the fields. Symfony serves GET and HEAD on the exact path.
- In `external`, omit `fields`. The external owner manages the file and response.
  Symfony creates no route or file. Redirect mode is unsupported.

Run `bin/console well-known:validate` and `bin/console well-known:doctor`.
Both report the warning in all three modes. Add `--strict` to fail on it.
