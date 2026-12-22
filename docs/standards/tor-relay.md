# Tor relay ownership proofs

Path `/.well-known/tor-relay/rsa-fingerprint.txt` for RSA. Path `/.well-known/tor-relay/ed25519-master-pubkey.txt` for Ed25519. **Core level L2**. Both files are disabled by default.

[Tor proposal 326](https://spec.torproject.org/proposals/326-tor-relay-well-known-uri-rfc8615.html) uses these files to link a domain to its relays. Replace the examples with public identifiers from relays you operate. Enable each file independently. Never list bridges, hashed bridge fingerprints, private keys or seeds. There is no endpoint at `/.well-known/tor-relay`.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/tor-relay.md) for field and transport requirements. Use HTTPS with a trusted certificate and allow automated retrieval.

Save this in `config/packages/well_known.yaml`.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    tor-relay/rsa-fingerprint.txt:
      enabled: false
      mode: static
      fields:
        fingerprints: ['A234567890123456789012345678901234567ABC']
    tor-relay/ed25519-master-pubkey.txt:
      enabled: false
      mode: dynamic
      fields:
        publicKeys: ['yp0fwtp4aa/VMyZJGz8vN7Km3zYet1YBZwqZEk1CwHI']
```

Set `enabled: true` after review. Either file supports `static` generation or `dynamic` GET and HEAD through the route loader. In `external` mode omit `fields`. The external server supplies the file and headers. The bundle creates no file or route. Redirect mode is unsupported.
