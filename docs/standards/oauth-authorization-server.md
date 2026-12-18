# OAuth authorization server metadata

Advertise OAuth authorization server metadata. Clients use it to discover service URLs and choose supported authorization and authentication options.

**Static and dynamic publication.** Path `/.well-known/oauth-authorization-server`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/oauth-authorization-server.md) for field and protocol requirements.

Static publication uses a root issuer. Use dynamic publication for identifiers with path segments. See Core for the resulting path.

## Configure publication

Place this in `config/packages/well_known.yaml`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```yaml
well_known:
  origin: https://auth.example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    oauth-authorization-server:
      enabled: false
      mode: static
      fields:
        issuer: https://auth.example.com
        authorization_endpoint: https://auth.example.com/authorize
        token_endpoint: https://auth.example.com/token
        response_types_supported:
        - code
        grant_types_supported:
        - authorization_code
        code_challenge_methods_supported:
        - S256
```

For static publication, create the public and private state directories before generating. Keep state outside the public root. Serve the file through your web server with the media type in the Core guide.

```sh
bin/console well-known:generate --dry-run
```

When the preview is correct, apply the writes with `bin/console well-known:generate`.

For dynamic publication, replace the endpoint entry under `well_known.endpoints` with the following mapping. Import the [bundle routes](../../README.md#http-routing) and rebuild the route cache.

```yaml
oauth-authorization-server:
  enabled: false
  mode: dynamic
  fields:
    issuer: https://auth.example.com
    authorization_endpoint: https://auth.example.com/authorize
    token_endpoint: https://auth.example.com/token
    response_types_supported:
    - code
    grant_types_supported:
    - authorization_code
    code_challenge_methods_supported:
    - S256
```

After enabling the endpoint with deployment values, check the configuration from your application.

```sh
bin/console well-known:status
bin/console well-known:validate
bin/console well-known:doctor
bin/console debug:router
```

## Environments and multiple origins

Keep `strict` for production. For local preview, set `origin: 'http://localhost:8085'` and put `validation_profile: development` under `when@dev.well_known` or `testing` under `when@test.well_known`. Set `issuer` to `http://localhost:8085` and keep the advertised service URLs HTTPS. See the [environment override example](../../README.md#development-and-test-environments).

For independent HTTPS host scopes, put each host’s endpoint settings under `well_known.hosts.<hostname>.endpoints`. Bring over the endpoint’s options and set origin-bound fields for that hostname. Keep each entry disabled until ready. For static hosting give each scope separate `output_directory` and `state_directory` values. See the [configuration reference](../../README.md#configuration).

## Expected document

Static generation writes `.well-known/oauth-authorization-server` under the output directory. With dynamic publication, GET returns this document with status 200.

Served as `application/json`.

```json
{"issuer":"https://auth.example.com","authorization_endpoint":"https://auth.example.com/authorize","token_endpoint":"https://auth.example.com/token","response_types_supported":["code"],"grant_types_supported":["authorization_code"],"code_challenge_methods_supported":["S256"]}
```
