# Related Website Sets

`/.well-known/related-website-set.json` is disabled by default.
IANA marks this registration as deprecated. Validation reports
`deprecated_registration` and allows publication.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/related-website-set.json.md)
for field checks and limitations. Use HTTPS and `application/json`.
Supply a trusted UTF-8 JSON file in `content` (maximum 256 KiB).
Review the file for secrets and replace the example before enabling it.
This example is for a member at `https://example.com`. It must point to a
different primary. To publish a primary file, set `role` to `primary` alongside
`mediaType` and match the publishing origin. Core preserves the original bytes.

Path `/.well-known/related-website-set.json`. In `config/packages/well_known.yaml`
use a quoted string for single-line JSON. For exact line endings, inject the
original file contents from a trusted source and compare the published bytes.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    related-website-set.json:
      enabled: false
      mode: static
      fields:
        mediaType: application/json
        content: '{"primary":"https://owner.example"}'
```

For `static`, create both directories, run `bin/console well-known:generate`
and configure the web server for JSON and `Cache-Control: no-store`.
For `dynamic`, keep the fields and let Symfony handle GET and HEAD.
For `external`, omit `fields`. The external owner manages the file and headers.
Symfony registers no route and generates no file. Redirect mode is unsupported.

Run `bin/console well-known:validate` and `bin/console well-known:doctor`.
Both report the warning in all three modes. With `--strict` they fail on it.
