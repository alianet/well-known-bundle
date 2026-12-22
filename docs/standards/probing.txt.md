# Network probe description

Path `/.well-known/probing.txt`. **Core level L2**. Disabled by default.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/probing.txt.md) for validation and transport limits.

Use this file to tell recipients what your network measurements do and how to reach the operator. Replace all examples and choose a future expiry before enabling publication.

[RFC 9511 §2.2](https://www.rfc-editor.org/rfc/rfc9511.html#section-2.2) recommends all five fields. The [RFC 9116 grammar](https://www.rfc-editor.org/rfc/rfc9116.html#section-4) requires at least one contact and exactly one expiry. Supply ordered HTTPS, mailto or tel URIs and a future RFC 3339 timestamp. Renew within a year and regenerate static files before expiry.

Optional `canonical` must include the exact public URL when set. Use one nonblank line for `description` and a list of language tags such as `en` or `pl-PL` for `preferred_languages`. Review the text for sensitive information.

Save this in `config/packages/well_known.yaml`.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    probing.txt:
      enabled: false
      mode: static
      fields:
        contact: ['mailto:lab@example.com']
        expires: '2030-01-01T00:00:00Z'
        canonical: ['https://example.com/.well-known/probing.txt']
        preferred_languages: [en, pl]
        description: 'We measure IPv6 reachability.'
```

Enable `static` for file generation or `dynamic` for GET and HEAD through the route loader. In `external` mode omit `fields`. The external server supplies the file and headers. The bundle creates no route or file. Redirect mode is unsupported.
