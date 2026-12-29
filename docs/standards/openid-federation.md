# OpenID Federation Entity Configuration

Publish a supplied, self-issued Entity Configuration JWT without changing its bytes.

Path `/.well-known/openid-federation`. Replace the disabled example with a verified public JWT before enabling publication. Its sample signature and key are synthetic. Rotate before `exp`. Never supply a private key.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/openid-federation.md) for validation limits. Serve as `application/entity-statement+jwt` with `Cache-Control: no-store`.

In `config/packages/well_known.yaml` use a quoted scalar to avoid adding a newline.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    openid-federation:
      enabled: false
      mode: static
      fields:
        content: "eyJ0eXAiOiJlbnRpdHktc3RhdGVtZW50K2p3dCIsImFsZyI6IkVkRFNBIiwia2lkIjoiZGVtbyJ9.eyJpc3MiOiJodHRwczovL2V4YW1wbGUuY29tIiwic3ViIjoiaHR0cHM6Ly9leGFtcGxlLmNvbSIsImlhdCI6MTcwMDAwMDAwMCwiZXhwIjo0MTAyNDQ0ODAwLCJqd2tzIjp7ImtleXMiOlt7ImtpZCI6ImRlbW8iLCJrdHkiOiJPS1AiLCJjcnYiOiJFZDI1NTE5IiwieCI6IkFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUEifV19fQ.ZGVtbw"
```

For static files preview with `bin/console well-known:generate --dry-run` and then generate without the flag. Remove stale files before switching modes. For `dynamic`, import the [routes](../../README.md#http-routing) and rebuild the cache. An expired endpoint responds with 503. For `external`, omit fields and manage the file and headers independently. The bundle creates no route or file in this mode.

For an entity such as `https://example.com/tenant/op/`, select `dynamic`. The bundle registers only `/tenant/op/.well-known/openid-federation` for that document. Static generation supports root entities only.
