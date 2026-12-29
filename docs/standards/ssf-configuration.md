# Shared Signals Framework transmitter metadata

Path `/.well-known/ssf-configuration`. Receivers use this JSON document to discover a transmitter and its stream management endpoints.

Use a [Core version supporting SSF](https://github.com/alianet/well-known/blob/HEAD/docs/standards/ssf-configuration.md).
Replace the sample values before enabling this endpoint.

In `config/packages/well_known.yaml` start with the endpoint disabled.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    ssf-configuration:
      enabled: false
      mode: static
      fields:
        issuer: https://example.com
        spec_version: '1_0'
        jwks_uri: https://example.com/keys
        delivery_methods_supported: ['urn:ietf:rfc:8935']
```

After enabling, run `bin/console well-known:validate`. Static generation supports root issuers.
Serve the generated file as `application/json`. For `issuer: https://example.com/team`,
set `mode: dynamic` and check `/.well-known/ssf-configuration/team` with `bin/console debug:router`.
With `mode: external`, omit `fields` and configure the other service to serve the document.
