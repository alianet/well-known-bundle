# security.txt

Give security researchers a predictable place to find your vulnerability reporting contacts. Include disclosure policy links and keep the expiry current.

**Static and dynamic publication.** Path `/.well-known/security.txt`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/security.txt.md) for field and protocol requirements.

## Configure publication

Place this in `config/packages/well_known.yaml`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    security.txt:
      enabled: false
      mode: static
      fields:
        contact:
        - mailto:security@example.com
        expires: '2027-06-01T00:00:00Z'
        canonical:
        - https://example.com/.well-known/security.txt
```

For static publication, create the public and private state directories before generating. Keep state outside the public root. Serve the file through your web server with the media type in the Core guide.

```sh
bin/console well-known:generate --dry-run
```

When the preview is correct, apply the writes with `bin/console well-known:generate`.

For dynamic publication, replace the endpoint entry under `well_known.endpoints` with the following mapping. Import the [bundle routes](../../README.md#http-routing) and rebuild the route cache.

```yaml
security.txt:
  enabled: false
  mode: dynamic
  fields:
    contact:
    - mailto:security@example.com
    expires: '2027-06-01T00:00:00Z'
    canonical:
    - https://example.com/.well-known/security.txt
```

After enabling the endpoint with deployment values, check the configuration from your application.

```sh
bin/console well-known:status
bin/console well-known:validate
bin/console well-known:doctor
bin/console debug:router
```

## Rotate before expiry

Run `well-known:validate` or `well-known:doctor` to check the configured
timestamp. `well-known:status` lists configured modes and enablement.

For static publication, check the deployed Expires line and schedule a
review before its deadline. After updating the timestamp, doctor and
`well-known:generate --dry-run` preview local changes against the ownership
manifest. Apply the update with `well-known:generate` and verify the
deployed file. Static serving continues until you replace or withdraw
the file through your deployment.

For dynamic publication, Core checks the expiry at request time. The
controller reuses its resolver while the service lives, including in
persistent PHP workers. A matched GET or HEAD at or after Expires
returns an empty 503 with `Cache-Control: no-store`. This also applies
after cold startup with expired configuration. A request-scoped PHP
process reconstructs the resolver when it first needs it. Symfony
compiled configuration still needs to reflect the deployment.

After editing and validating the replacement, rebuild the application's
container and routing cache for the serving environment and restart or
gracefully reload every persistent HTTP worker using your runtime's
deployment procedure. For example, run `APP_ENV=prod APP_DEBUG=0 bin/console
cache:clear` in the replacement release before switching workers to it.
Verify GET on each configured origin after the rollout. Old workers
continue to use their old snapshots until replaced.

## Environments and multiple origins

Keep `strict` for production. For local preview, set `origin: 'http://localhost:8085'` and put `validation_profile: development` under `when@dev.well_known` or `testing` under `when@test.well_known`. If you include `canonical`, set it to the exact preview URL `http://localhost:8085/.well-known/security.txt`. Use a future expiry. See the [environment override example](../../README.md#development-and-test-environments).

For independent HTTPS host scopes, put each host’s endpoint settings under `well_known.hosts.<hostname>.endpoints`. Bring over the endpoint’s options and set origin-bound fields for that hostname. Keep each entry disabled until ready. For static hosting give each scope separate `output_directory` and `state_directory` values. See the [configuration reference](../../README.md#configuration).

## Expected document

Static generation writes `.well-known/security.txt` under the output directory. With dynamic publication, GET returns this document with status 200.

Served as `text/plain; charset=utf-8`.

```text
Contact: mailto:security@example.com
Expires: 2027-06-01T00:00:00Z
Canonical: https://example.com/.well-known/security.txt
```
