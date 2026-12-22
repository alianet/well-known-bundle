# Privacy Sandbox attestations

`/.well-known/privacy-sandbox-attestations.json` is disabled by default.
IANA marks this registration as deprecated. Validation reports
`deprecated_registration` and allows publication.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/privacy-sandbox-attestations.json.md)
for field checks and limitations. Use HTTPS and `application/json`.
Supply the original public Google file as a string in `content` (maximum 256 KiB).
Review the file for secrets. Replace the synthetic example before enabling it.
Keep all whitespace, including the final newline.

Path `/.well-known/privacy-sandbox-attestations.json`. In `config/packages/well_known.yaml`
use a quoted string for single-line JSON. For exact line endings, inject the
original file contents from a trusted source and compare the published bytes.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    privacy-sandbox-attestations.json:
      enabled: false
      mode: static
      fields:
        mediaType: application/json
        content: '{"attestation_parser_version":1,"attestation_version":1,"privacy_policy":"https://example.com/privacy","ownership_token":"sample","issued_seconds_since_epoch":1700000000,"expiry_seconds_since_epoch":1800000000,"enrollment_id":"demo","platform_attestations":{"web":{"topics_api":[{"ServiceNotUsedForIdentifyingUserAcrossSites":true}]}}}'
```

For `static`, create both directories, run `bin/console well-known:generate`
and configure the web server for JSON and `Cache-Control: no-store`.
For `dynamic`, keep the fields and let Symfony handle GET and HEAD.
For `external`, omit `fields`. The external owner manages the file and headers.
Symfony registers no route and generates no file. Redirect mode is unsupported.

Run `bin/console well-known:validate` and `bin/console well-known:doctor`.
Both report the warning in all three modes. With `--strict` they fail on it.
