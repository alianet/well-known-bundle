# Thread

Declare ownership of `/.well-known/thread` in `config/packages/well_known.yaml`.

```yaml
well_known:
  origin: https://example.org
  endpoints:
    thread:
      enabled: false
      mode: external
```

Set `enabled` to true only for the intended host. Run
`bin/console well-known:describe thread` and `bin/console well-known:validate`.
The format is not validated. The origin scopes the declaration and creates
no Symfony route, redirect or file. Configure the external service separately.

All profiles reject static, dynamic and redirect modes because the external
service owns the protocol. Omit fields, providers and locations.
See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/thread.md)
for the specification access limits.
