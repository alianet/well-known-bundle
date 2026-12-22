# CoAP over WebSockets

[Core requirements](https://github.com/alianet/well-known/blob/HEAD/docs/standards/coap.md)

Record ownership of `/.well-known/coap` in `config/packages/well_known.yaml`.

```yaml
well_known:
  origin: https://example.org
  endpoints:
    coap:
      enabled: false
      mode: external
```

Set `enabled` to true only for the intended host. The default mode is
`external`. Omit fields, providers and locations. Static, dynamic and redirect
modes fail configuration because a WebSocket server must negotiate `coap`.

The bundle registers no route and writes no file. Delegate the exact HTTP/1.1
GET upgrade to the external server before Symfony. Verify the public Host,
browser Origin, TLS, the 101 response and `Sec-WebSocket-Protocol: coap`
at that server. Bundle validation cannot test the live session.
