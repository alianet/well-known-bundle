# Third-party cookie grace period

`/.well-known/tpcd/grace-period.json` is disabled by default.
IANA marks this registration as deprecated. Validation reports
`deprecated_registration` and allows publication.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/tpcd.md)
for field checks and limitations. Use HTTPS and `application/json`.
Supply a trusted UTF-8 JSON file in `content` (maximum 256 KiB).
Review the file for secrets and replace the example before enabling it.
Set at least one of `FirstPartyOptOutPercentage`, `ThirdPartyOptOutPercentage`
or `SubdomainOptOuts`. Percentages must be 0, 25, 50 or 100. Additional JSON
members are preserved. Only the exact file path is served. Configure the web
server to return 404 for `/.well-known/tpcd` instead of redirecting to a directory.

Path `/.well-known/tpcd/grace-period.json`. In `config/packages/well_known.yaml`
use a quoted string for single-line JSON. For exact line endings, inject the
original file contents from a trusted source and compare the published bytes.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    tpcd/grace-period.json:
      enabled: false
      mode: static
      fields:
        mediaType: application/json
        content: '{"FirstPartyOptOutPercentage":25}'
```

For `static`, create both directories, run `bin/console well-known:generate`
and configure the web server for JSON and `Cache-Control: no-store`.
For `dynamic`, keep the fields and let Symfony handle GET and HEAD.
For `external`, omit `fields`. The external owner manages the file and headers.
Symfony registers no route and generates no file. Redirect mode is unsupported.

Run `bin/console well-known:validate` and `bin/console well-known:doctor`.
Both report the warning in all three modes. With `--strict` they fail on it.
