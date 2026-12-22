# JournalList publisher affiliations

Publish the associations, accounts and policies your newsroom has reviewed. The document is disabled by default. Replace the sample records before enabling it.

Path `/.well-known/trust.txt`. **Core level L2**.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/trust.txt.md) for all ten variables and the 256 KiB limit. Keep each declaration on one line. Serve UTF-8 plain text and arrange a separate legacy copy at `/trust.txt` for older readers.

In `config/packages/well_known.yaml`, preserve the sequence under `fields.records`.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    trust.txt:
      enabled: false
      mode: static
      fields:
        records:
          - 'belongto=https://press.example.org/'
          - 'social=https://social.example.org/News'
          - 'disclosure=/ethics/'
          - 'datatrainingallowed=no'
```

Enable `static` for file generation or `dynamic` for GET and HEAD through the route loader. In `external` mode omit `fields`. The external server supplies the file and headers. The bundle creates no route or file. Redirect mode is unsupported.
