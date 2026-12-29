# UMA 2.0 authorization server metadata

Path `/.well-known/uma2-configuration`. Discover the authorization server, its optional claims interaction endpoint and supported UMA profile URIs.

Use a [Core version supporting UMA](https://github.com/alianet/well-known/blob/HEAD/docs/standards/uma2-configuration.md).
Replace the sample values before enabling this endpoint.

In `config/packages/well_known.yaml` start with the endpoint disabled.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    uma2-configuration:
      enabled: false
      mode: static
      fields:
        issuer: https://example.com
        authorization_endpoint: https://example.com/authorize
        token_endpoint: https://example.com/token
        response_types_supported: [code]
        grant_types_supported: [authorization_code, 'urn:ietf:params:oauth:grant-type:uma-ticket']
        claims_interaction_endpoint: https://example.com/claims
        uma_profiles_supported: ['https://example.com/profiles/bearer']
```

After enabling, run `bin/console well-known:validate`. Static generation supports root issuers.
Serve the generated file as `application/json`. For `issuer: https://example.com/team`,
set `mode: dynamic` and check `/team/.well-known/uma2-configuration` with `bin/console debug:router`.
With `mode: external`, omit `fields` and configure the other service to serve the document.
