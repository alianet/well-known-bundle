# Domain control proofs for certificate authorities

Path `/.well-known/pki-validation/{filename}` serves a CA file for domain validation.
The service is disabled by default and creates no static file.

Install compatible Core and import the bundle routes. Implement
`Alianet\WellKnown\Http\PkiValidationHandler` and enable the endpoint only
when the application can supply active CA records.

```yaml
services:
    app.pki:
        class: App\DomainProofs
        tags: ['well_known.service']

well_known:
    origin: https://data.example
    endpoints:
        pki-validation: {enabled: false, mode: dynamic, provider: app.pki}
```

Return a PkiProof bound to the stored origin and filename, or null for a
missing or expired proof. GET serves text/plain. HEAD omits the body.
Configure trusted hosts and proxies. Strict mode uses HTTP port 80 or HTTPS
port 443 on qualified DNS names. Local ports require development or testing.

For a CA that follows redirects, use
`{enabled: true, mode: redirect, location: /proofs}` for a 307 to
`/proofs/{filename}`. Isolate each domain's destination. Use
`{enabled: true, mode: external}` to leave the directory and routing to
the operator. Static mode is rejected.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/pki-validation.md) for proof constraints and CA responsibilities.
