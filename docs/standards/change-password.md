# Change password discovery

Give password managers a predictable URL for starting an account password update. The redirect points to your application’s existing password change page.

**Redirect publication.** Path `/.well-known/change-password`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/change-password.md) for field and protocol requirements.

## Configure publication

The default mode is `redirect`. A disabled entry can be as short as
`change-password: { enabled: false }`. Set a location or Symfony route before enabling it.

Place this in `config/packages/well_known.yaml`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```yaml
well_known:
  origin: https://example.com
  endpoints:
    change-password:
      enabled: false
      mode: redirect
      location: /account/password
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
HTTP/1.1 302 Found
Location: /account/password
Cache-Control: no-store, private
```
