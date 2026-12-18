# CardDAV discovery

Help contacts clients locate an existing CardDAV service. The endpoint redirects discovery requests to the configured address book service.

**Redirect publication.** Path `/.well-known/carddav`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/carddav.md) for field and protocol requirements.

## Configure publication

Place this in `config/packages/well_known.yaml`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```yaml
well_known:
  origin: https://example.com
  endpoints:
    carddav:
      enabled: false
      mode: redirect
      location: /servlet/carddav
```

Import the [bundle routes](../../README.md#http-routing) and rebuild the route cache. Alternatively use `route` in place of `location` with a Symfony route name that resolves to a root-relative path on the same origin.

After enabling the endpoint with deployment values, check the configuration from your application.

```sh
bin/console well-known:status
bin/console well-known:validate
bin/console well-known:doctor
bin/console debug:router
```

## Environments and multiple origins

Keep `strict` for production. For local preview, set `origin: 'http://localhost:8085'` and put `validation_profile: development` under `when@dev.well_known` or `testing` under `when@test.well_known`. See the [environment override example](../../README.md#development-and-test-environments).

For independent HTTPS host scopes, put each host’s endpoint settings under `well_known.hosts.<hostname>.endpoints`. Bring over the endpoint’s options and set origin-bound fields for that hostname. Keep each entry disabled until ready. See the [configuration reference](../../README.md#configuration).

## Expected response

```http
HTTP/1.1 307 Temporary Redirect
Location: /servlet/carddav
Cache-Control: no-cache, private
```
