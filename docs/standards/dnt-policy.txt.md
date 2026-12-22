# EFF Do Not Track policy

Publishing this file commits the domain to the [EFF Do Not Track policy](https://www.eff.org/dnt-policy). Confirm compliance before enabling it.

Path `/.well-known/dnt-policy.txt`. See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/dnt-policy.txt.md).

Supply the [original EFF 1.0 file](https://raw.githubusercontent.com/EFForg/dnt-policy/master/dnt-policy-1.0.txt) as the **value** of `content`. Preserve spaces, LF line endings and the example domain. A filename or URL will fail validation. Core checks SHA-256 against the [EFF list](https://github.com/EFForg/dnt-policy/blob/master/dnt-policies.json) and rejects unlisted edits, unknown versions and private keys. It accepts the original 1.0 file (10,551 bytes), its three listed variants (CRLF, no final newline or no trailing spaces), and the historical preliminary, 0.1 and 0.2 files. Each match is exact. Use the original 1.0 file for new deployments. The local input limit is 64 KiB.

Serve over HTTPS with `text/plain`. Development and testing allow HTTP previews with a warning and apply the same byte checks. Leave the endpoint disabled until ready.

In `config/packages/well_known.yaml`, use a JSON-escaped double-quoted string for the original file to preserve whitespace. Replace the empty string before enabling publication.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    dnt-policy.txt:
      enabled: false
      mode: static
      fields:
        content: ""
```

Use `static` to generate the file or `dynamic` to serve the same bytes via the bundle route loader. In `external` mode omit `fields`. The external server owns the file and must preserve its bytes and headers. The bundle creates no file or route in that mode.
