# MASQUE proxy

Declare ownership in `config/packages/well_known.yaml`.

```yaml
well_known:
  origin: https://example.org
  endpoints:
    masque:
      enabled: false
      mode: external
```

Enable the marker for the intended host to include both templates in
`bin/console well-known:validate`. Strict requires HTTPS. Local HTTP in
development or testing fails the strict transport check.

The bundle creates no route or file. Static, dynamic and redirect modes
are rejected because HTTP Datagrams require an external MASQUE server.
Omit fields, providers and locations. Configure the edge independently for
`/.well-known/masque/udp/{target_host}/{target_port}/` and
`/.well-known/masque/ip/{target}/{ipproto}/`. The external owner handles
GET Upgrade, extended CONNECT, access control and target validation.
See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/masque.md).
