# DOTS signal channel

Declare external ownership for the intended host in `config/packages/well_known.yaml`.

```yaml
well_known:
  origin: https://example.org
  endpoints:
    dots:
      enabled: false
      mode: external
```

Set `enabled` to true to include the marker in `bin/console well-known:validate`.
The origin scopes the marker. It does not specify the CoAP destination.
Leave out fields, providers and locations. Static, dynamic and redirect
modes fail with a configuration error in every profile.

The bundle creates no Symfony route or file for `/.well-known/dots/{operation}`.
An external DOTS server handles mitigation, session configuration and
heartbeats over CoAP. Verify these operations independently using the
[Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/dots.md).
