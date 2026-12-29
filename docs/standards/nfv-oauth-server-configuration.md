# ETSI NFV OAuth server metadata

Path `/.well-known/nfv-oauth-server-configuration`. NFV API consumers use this document to locate the token endpoint and public keys and discover server capabilities.

Use a [Core version supporting NFV OAuth](https://github.com/alianet/well-known/blob/HEAD/docs/standards/nfv-oauth-server-configuration.md).
Replace the sample values before enabling this endpoint.

In `config/packages/well_known.yaml` start with the endpoint disabled.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    nfv-oauth-server-configuration:
      enabled: false
      mode: static
      fields:
        issuer: https://example.com
        token_endpoint: https://example.com/token
        jwks_uri: https://example.com/keys
        response_types_supported: ['token nfv_token']
        grant_types_supported: ['client_credentials']
        nfv_token_signing_alg_values_supported: ['RS256']
        tls_client_certificate_bound_access_tokens: true
```

After enabling, run `bin/console well-known:validate`. Static generation supports root issuers.
Serve the generated file as `application/json`. For `issuer: https://example.com/team`,
set `mode: dynamic` and check `/.well-known/nfv-oauth-server-configuration/team` with `bin/console debug:router`.
With `mode: external`, omit `fields` and configure the other service to serve the document.
