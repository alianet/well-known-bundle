# SD-JWT VC issuer metadata

Path `/.well-known/jwt-vc-issuer`. Publish public verification keys or a URL for a JWK Set.
[SD-JWT VC draft 28, §§3–4](https://datatracker.ietf.org/doc/html/draft-ietf-oauth-sd-jwt-vc-28#section-4)
requires GET and `application/json`. Copy the issuer exactly from the JWT `iss`, including case and any final slash.
Use the publication origin and exactly one of `jwks_uri` or `jwks`. Replace the example values before enabling publication.

Use a [Core version supporting this endpoint](https://github.com/alianet/well-known/blob/HEAD/docs/standards/jwt-vc-issuer.md).

In `config/packages/well_known.yaml` start with the endpoint disabled.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    jwt-vc-issuer:
      enabled: false
      mode: static
      fields:
        issuer: https://example.com
        jwks_uri: https://example.com/keys
```

Run `bin/console well-known:validate`. In static mode serve the generated file as JSON.
Use `mode: dynamic` for an exact route, including issuers with paths.
For `https://example.com/team/` the route is `/.well-known/jwt-vc-issuer/team`.
With `mode: external` omit fields and let the external service handle publication.
