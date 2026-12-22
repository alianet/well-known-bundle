# EDHOC key exchange

Record external ownership of `/.well-known/edhoc` in `config/packages/well_known.yaml`.

```yaml
well_known:
  origin: https://example.org
  endpoints:
    edhoc:
      enabled: false
      mode: external
```

Set `enabled` to true for the intended host and run `bin/console well-known:validate`.
The origin scopes the marker. It does not specify a CoAP destination.
Omit fields, providers and locations. Static, dynamic and redirect modes
fail in all validation profiles.

The bundle creates no Symfony route or file. An external CoAP service
handles POST, session state and credentials. Verify the exchange there
using the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/edhoc.md).
