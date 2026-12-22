# STUN key delivery

Path `/.well-known/stun-key` delivers STUN keys over mutually authenticated HTTPS. Disabled by default in every profile.

```yaml
well_known:
    origin: https://as.example
    endpoints:
        stun-key: { enabled: false, mode: dynamic, provider: app.stun }
```

Implement `Alianet\WellKnown\Http\StunKeyHandler` as app.stun with the
`well_known.service` tag or autoconfiguration. Before enabling the service,
configure mandatory client certificate verification. In
`authorizeClientCertificate`, check the current verified peer and its
permission for the origin, service and name. Use trusted TLS state from
the current request. Deny missing identity and ignore client headers.
In `issue`, supply fresh key material according to the
[Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/stun-key.md).
Never configure keys in YAML.

[RFC 7635 §4.1.1](https://www.rfc-editor.org/rfc/rfc7635.html#section-4.1.1)
uses GET with service and name. Successful responses are application/json
with no-store. HEAD checks authorization without issuing keys. Disable
Symfony profiling, body logging, caching and proxy buffering for this path.
Use `{ enabled: true, mode: external }` for a separate service without a
local route. Redirect and static modes are unsupported.
