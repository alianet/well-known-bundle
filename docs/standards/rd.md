# CoRE Resource Directory simple registration

Record the external owner in `config/packages/well_known.yaml`.

```yaml
well_known:
  origin: https://example.org
  endpoints:
    rd:
      enabled: false
      mode: external
```

Set `enabled` to true for the intended host and run `bin/console well-known:validate`.
The origin scopes the ownership declaration. Configure the CoAP directory
separately. Do not supply document fields, a provider or a redirect location.

The bundle creates no file or Symfony route. All profiles reject static,
dynamic and redirect modes because [RFC 9176 §4](https://www.rfc-editor.org/rfc/rfc9176.html#section-4)
excludes simple registration from HTTP. Verify the empty CoAP POST to
`/.well-known/rd` and the discovery callback on the external service using
the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/rd.md).
