# API catalog

Publish machine-readable links to your API resources. Clients can follow the catalog’s Linkset to discover information about available APIs.

**Static and dynamic publication.** Path `/.well-known/api-catalog`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/api-catalog.md) for field and protocol requirements.

## Configure publication

Place this in `config/packages/well_known.yaml`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    api-catalog:
      enabled: false
      mode: static
      fields:
        anchor: https://example.com/.well-known/api-catalog
        urls:
        - https://developer.example.com/orders
        - https://partner.example.net/shipments
```

For static publication, create the public and private state directories before generating. Keep state outside the public root. Serve the file through your web server with the media type in the Core guide.

```sh
bin/console well-known:generate --dry-run
```

When the preview is correct, apply the writes with `bin/console well-known:generate`.

For dynamic publication, replace the endpoint entry under `well_known.endpoints` with the following mapping. Import the [bundle routes](../../README.md#http-routing) and rebuild the route cache.

```yaml
api-catalog:
  enabled: false
  mode: dynamic
  fields:
    anchor: https://example.com/.well-known/api-catalog
    urls:
    - https://developer.example.com/orders
    - https://partner.example.net/shipments
```

Dynamic responses and the CLI-generated Apache and Nginx snippets include the catalog Link header. For other static hosting setups, configure the same header on your HTTPS virtual host. See the [Core static hosting guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/api-catalog.md#static-hosting).

After enabling the endpoint with deployment values, check the configuration from your application.

```sh
bin/console well-known:status
bin/console well-known:validate
bin/console well-known:doctor
bin/console debug:router
```

## Environments and multiple origins

Keep `strict` for production. For local preview, set `origin: 'http://localhost:8085'` and put `validation_profile: development` under `when@dev.well_known` or `testing` under `when@test.well_known`. Set `anchor` to `http://localhost:8085/.well-known/api-catalog` and keep the catalog item URLs HTTPS. See the [environment override example](../../README.md#development-and-test-environments).

For independent HTTPS host scopes, put each host’s endpoint settings under `well_known.hosts.<hostname>.endpoints`. Bring over the endpoint’s options and set origin-bound fields for that hostname. Keep each entry disabled until ready. For static hosting give each scope separate `output_directory` and `state_directory` values. See the [configuration reference](../../README.md#configuration).

## Expected document

Static generation writes `.well-known/api-catalog` under the output directory. With dynamic publication, GET returns this document with status 200.

Served as `application/linkset+json; profile="https://www.rfc-editor.org/info/rfc9727"`.

```json
{"linkset":[{"anchor":"https://example.com/.well-known/api-catalog","item":[{"href":"https://developer.example.com/orders"},{"href":"https://partner.example.net/shipments"}]}]}
```
