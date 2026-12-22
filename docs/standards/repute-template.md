# Reputation query templates

Path `/.well-known/repute-template`. **Core level L2**. Disabled by default.

[RFC 7072 §§3.2–3.5](https://www.rfc-editor.org/rfc/rfc7072.html#section-3.2) lets clients discover how to query a reputation service. List templates in preference order. Enable only after testing the corresponding query endpoints.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/repute-template.md) for validation and transport limits.

Save this in `config/packages/well_known.yaml`.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    repute-template:
      enabled: false
      mode: static
      fields:
        templates:
          - 'https://{service}/{application}/{subject}{?assertion}'
          - 'http://{service}/{application}/{subject}/{assertion}'
```

Enable `static` for file generation or `dynamic` for GET and HEAD through the route loader. In `external` mode omit `fields`. The external server supplies the file and headers. The bundle creates no route or file. Redirect mode is unsupported.
