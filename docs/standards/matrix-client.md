# Matrix client discovery

Point Matrix clients toward the client API and optionally an identity server. Use discovery when those services run at a different origin from the Matrix server name.

**Static and dynamic publication.** Path `/.well-known/matrix/client`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/matrix-client.md) for field and protocol requirements.

## Configure publication

Place this in `config/packages/well_known.yaml`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    matrix/client:
      enabled: false
      mode: static
      fields:
        homeserver: https://matrix.example.com:8448/client/
        identity_server: https://identity.example.com
```

For static publication, create the public and private state directories before generating. Keep state outside the public root. Serve the file through your web server with the media type in the Core guide.

```sh
bin/console well-known:generate --dry-run
```

When the preview is correct, apply the writes with `bin/console well-known:generate`.

For dynamic publication, change `mode` to `dynamic` and keep the same `fields`.
Alternatively, use the inline mapping below. Choose one form per endpoint. Import the [bundle routes](../../README.md#http-routing) and rebuild the route cache.

```yaml
matrix/client:
  enabled: false
  mode: dynamic
  homeserver: https://matrix.example.com:8448/client/
  identity_server: https://identity.example.com
```

After enabling the endpoint with deployment values, check the configuration from your application.

```sh
bin/console well-known:status
bin/console well-known:validate
bin/console well-known:doctor
bin/console debug:router
```

## Environments and multiple origins

Keep `strict` for production. For local preview, set `origin: 'http://localhost:8085'` and put `validation_profile: development` under `when@dev.well_known` or `testing` under `when@test.well_known`. HTTP base URLs are also accepted with warnings in these profiles. See the [environment override example](../../README.md#development-and-test-environments).

For independent HTTPS host scopes, put each host’s endpoint settings under `well_known.hosts.<hostname>.endpoints`. Bring over the endpoint’s options and set origin-bound fields for that hostname. Keep each entry disabled until ready. For static hosting give each scope separate `output_directory` and `state_directory` values. See the [configuration reference](../../README.md#configuration).

## Expected document

Static generation writes `.well-known/matrix/client` under the output directory. With dynamic publication, GET returns this document with status 200.

Served as `application/json`.

```json
{"m.homeserver":{"base_url":"https://matrix.example.com:8448/client/"},"m.identity_server":{"base_url":"https://identity.example.com"}}
```

The renderer emits this body without a trailing newline.
