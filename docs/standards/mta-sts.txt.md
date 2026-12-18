# mta-sts.txt

Advertise an SMTP transport security policy for a mail domain. Sending systems use the policy to identify acceptable mail exchangers and TLS handling.

**Static and dynamic publication.** Path `/.well-known/mta-sts.txt`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/mta-sts.txt.md) for field and protocol requirements.

## Configure publication

Place this in `config/packages/well_known.yaml`. Keep the sample disabled in shared configuration. Replace its illustrative values before enabling a real deployment.

```yaml
well_known:
  origin: https://mta-sts.example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    mta-sts.txt:
      enabled: false
      mode: static
      fields:
        policy_mode: testing
        max_age: 86400
        mx:
        - mx1.example.com
        - '*.mx.example.com'
```

For static publication, create the public and private state directories before generating. Keep state outside the public root. Serve the file through your web server with the media type in the Core guide.

```sh
bin/console well-known:generate --dry-run
```

When the preview is correct, apply the writes with `bin/console well-known:generate`.

For dynamic publication, replace the endpoint entry under `well_known.endpoints` with the following mapping. Import the [bundle routes](../../README.md#http-routing) and rebuild the route cache.

```yaml
mta-sts.txt:
  enabled: false
  mode: dynamic
  fields:
    policy_mode: testing
    max_age: 86400
    mx:
    - mx1.example.com
    - '*.mx.example.com'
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

For independent HTTPS host scopes, put each host’s endpoint settings under `well_known.hosts.<hostname>.endpoints`. Bring over the endpoint’s options and set origin-bound fields for that hostname. Keep each entry disabled until ready. For static hosting give each scope separate `output_directory` and `state_directory` values. Use each mail domain’s `mta-sts` policy host. See the [configuration reference](../../README.md#configuration).

## Expected document

Static generation writes `.well-known/mta-sts.txt` under the output directory. With dynamic publication, GET returns this document with status 200.

Served as `text/plain; charset=us-ascii`. The rendered file uses CRLF line endings.

```text
version: STSv1
mode: testing
mx: mx1.example.com
mx: *.mx.example.com
max_age: 86400
```
