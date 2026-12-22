# EAP authentication over CoAP

Record the owner of `/.well-known/coap-eap` in `config/packages/well_known.yaml`.

```yaml
well_known:
  origin: https://example.org
  endpoints:
    coap-eap:
      enabled: false
      mode: external
```

Set `enabled` to true for the intended host to include the marker in
`bin/console well-known:validate`. The origin scopes the marker. It is
never used as a CoAP destination. Leave out fields, providers and locations.
Static, dynamic and redirect modes fail in every validation profile.

The bundle creates no file or Symfony route. An external CoAP authenticator
handles the CoAP POST and subsequent session. Check the trigger separately
using the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/coap-eap.md).
