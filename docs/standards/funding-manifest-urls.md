# Funding manifest URLs

Point funding tools to the manifests associated with a project or host. The well-known document lists the manifest URLs.

**Static and dynamic publication.** Path `/.well-known/funding-manifest-urls`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/funding-manifest-urls.md) for field and protocol requirements.

## Configure publication

Place this in `config/packages/well_known.yaml`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    funding-manifest-urls:
      enabled: false
      mode: static
      fields:
        urls:
        - https://funding.example.org/project-one/funding.json
        - https://funding.example.org/project-two/funding.json
```

For static publication, create the public and private state directories before generating. Keep state outside the public root. Serve the file through your web server with the media type in the Core guide.

```sh
bin/console well-known:generate --dry-run
```

When the preview is correct, apply the writes with `bin/console well-known:generate`.

For dynamic publication, replace the endpoint entry under `well_known.endpoints` with the following mapping. Import the [bundle routes](../../README.md#http-routing) and rebuild the route cache.

```yaml
funding-manifest-urls:
  enabled: false
  mode: dynamic
  fields:
    urls:
    - https://funding.example.org/project-one/funding.json
    - https://funding.example.org/project-two/funding.json
```

After enabling the endpoint with deployment values, check the configuration from your application.

```sh
bin/console well-known:status
bin/console well-known:validate
bin/console well-known:doctor
bin/console debug:router
```

## Environments and multiple origins

Keep `strict` for production. For local preview, set `origin: 'http://localhost:8085'` and put `validation_profile: development` under `when@dev.well_known` or `testing` under `when@test.well_known`. See the [environment override example](../../README.md#development-and-test-environments).

For independent HTTPS host scopes, put each host’s endpoint settings under `well_known.hosts.<hostname>.endpoints`. Bring over the endpoint’s options and set origin-bound fields for that hostname. Keep each entry disabled until ready. For static hosting give each scope separate `output_directory` and `state_directory` values. See the [configuration reference](../../README.md#configuration).

## Expected document

Static generation writes `.well-known/funding-manifest-urls` under the output directory. With dynamic publication, GET returns this document with status 200.

Served as `text/plain`.

```text
https://funding.example.org/project-one/funding.json
https://funding.example.org/project-two/funding.json
```
