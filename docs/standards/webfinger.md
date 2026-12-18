# WebFinger

Resolve a public resource URI to a JSON Resource Descriptor. A tenant-specific provider can expose account or service links with optional relation filtering.

**Dynamic publication.** Path `/.well-known/webfinger`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/webfinger.md) for field and protocol requirements.

## Configure publication

Place this in `config/packages/well_known.yaml`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```yaml
well_known:
  origin: https://accounts.example.com
  endpoints:
    webfinger:
      enabled: false
      mode: dynamic
      provider: app.accounts.webfinger
```

Register `app.accounts.webfinger` as a service implementing `Alianet\WellKnown\Http\WebFingerProvider` and tag it `well_known.webfinger_provider` if auto-configuration is disabled. Use a separate provider for each tenant. Import the [bundle routes](../../README.md#http-routing) and rebuild the route cache.

After enabling the endpoint with deployment values, check the configuration from your application.

```sh
bin/console well-known:status
bin/console well-known:validate
bin/console well-known:doctor
bin/console debug:router
```

## Environments and multiple origins

Keep `strict` for production. For local preview, set `origin: 'http://localhost:8085'` and put `validation_profile: development` under `when@dev.well_known` or `testing` under `when@test.well_known`. See the [environment override example](../../README.md#development-and-test-environments).

For independent HTTPS host scopes, put each host’s endpoint settings under `well_known.hosts.<hostname>.endpoints`. Bring over the endpoint’s options and set origin-bound fields for that hostname. Keep each entry disabled until ready. Configure the matching tenant’s provider in each scope. See the [configuration reference](../../README.md#configuration).

## Expected response

Request `GET /.well-known/webfinger?resource=acct%3Aalice%40example.com` with a provider that recognizes `acct:alice@example.com`.

```http
HTTP/1.1 200 OK
Content-Type: application/jrd+json
Cache-Control: no-store, private
Access-Control-Allow-Origin: *

{"subject":"acct:alice@example.com","links":[{"rel":"https://webfinger.net/rel/profile-page","href":"https://example.com/alice"}]}
```
