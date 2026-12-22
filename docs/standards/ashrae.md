# BACnet/WS discovery

Path `/.well-known/ashrae` identifies an external BACnet/WS discovery service. The response format is not validated.

[Core requirements](https://github.com/alianet/well-known/blob/HEAD/docs/standards/ashrae.md)

Use this disabled example in `config/packages/well_known.yaml`.

```yaml
well_known:
  origin: https://example.org
  endpoints:
    ashrae:
      enabled: false
      mode: external
```

Set `enabled` to true to record external ownership. The bundle creates no
route, provider or file. Omit fields, locations and other publication options.
Static, dynamic and redirect modes are rejected. Configure the web server
separately to pass the exact path to the BACnet/WS service.

Run `php bin/console well-known:validate` to check the public port.
Strict mode requires HTTP on 80 or HTTPS on 443. Development and testing
warn on other ports. Verify unauthenticated GET, TLS, response limits and
`text/plain` links on the external server.
