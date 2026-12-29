# DID Configuration

Path `/.well-known/did-configuration.json`. A domain publishes signed credentials linking its origin to one or more decentralized identifiers.

Use a [Core version supporting DID Configuration](https://github.com/alianet/well-known/blob/HEAD/docs/standards/did-configuration.json.md).
The example signature is fictional. Replace the entire credential with a signed credential for your exact origin before enabling publication. Keep private keys offline. Core checks structure and dates only. Verify signatures independently and rotate credentials before expiry.

In `config/packages/well_known.yaml` start with the endpoint disabled.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    did-configuration.json:
      enabled: false
      mode: static
      fields:
        '@context': https://identity.foundation/.well-known/did-configuration/v1
        linked_dids:
        - '@context':
          - https://www.w3.org/2018/credentials/v1
          - https://identity.foundation/.well-known/did-configuration/v1
          type:
          - VerifiableCredential
          - DomainLinkageCredential
          issuer: did:example:alice
          issuanceDate: '2025-01-01T00:00:00Z'
          expirationDate: '2099-01-01T00:00:00Z'
          credentialSubject:
            id: did:example:alice
            origin: https://example.com
          proof:
            type: Ed25519Signature2020
            created: '2025-01-01T00:00:00Z'
            verificationMethod: did:example:alice#key-1
            proofPurpose: assertionMethod
            proofValue: zExampleOnly
```

Run `bin/console well-known:validate` after enabling. In static mode serve the generated file as `application/json` over HTTPS. In dynamic mode Symfony serves the fixed route. For external hosting use `mode: external` and omit `fields`. The bundle then leaves both the file and route to the external provider.
