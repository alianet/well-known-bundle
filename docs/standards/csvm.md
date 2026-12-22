# CSV metadata locations

Path `/.well-known/csvm`. **Core level L2**. Disabled by default.

[W3C CSVW Model §5.3](https://www.w3.org/TR/tabular-data-model/#default-locations-and-site-wide-location-configuration) lets CSV readers try metadata locations in order. The example lists the defaults readers use after a 4xx or 5xx response. A custom list replaces both defaults. Keep them at the end if you want them as fallbacks.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/csvm.md) for validation and transport limits.

Save this in `config/packages/well_known.yaml`.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    csvm:
      enabled: false
      mode: static
      fields:
        templates:
          - '{+url}-metadata.json'
          - 'csv-metadata.json'
```

Enable `static` for file generation or `dynamic` for GET and HEAD through the route loader. In `external` mode omit `fields`. The external server supplies the file and headers. The bundle creates no route or file. Redirect mode is unsupported.
