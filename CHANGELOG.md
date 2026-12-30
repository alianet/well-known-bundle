# Changelog

## 0.3.0 — 2026-12-30

**Upgrade requirement** — Bundle 0.3.0 requires Core `^0.3.0`. PHP and Symfony
requirements are unchanged. Core now rejects malformed `scopes_supported`
entries in every validation profile. List each OAuth or OpenID Connect scope
separately. See the [upgrade instructions](docs/releases/0.3.0.md).

### Document publishing

Eight new documents support static, dynamic and external publication.
All are disabled by default.

- [GNAP discovery for resource servers](docs/standards/gnap-as-rs.md)
- [ETSI NFV OAuth server metadata](docs/standards/nfv-oauth-server-configuration.md)
- [Privacy Pass issuer directory](docs/standards/private-token-issuer-directory.md)
- [OpenID Federation](docs/standards/openid-federation.md)
- [DID Configuration](docs/standards/did-configuration.json.md) for domain linkage credentials
- [SSF 1.0 transmitter metadata](docs/standards/ssf-configuration.md)
- [UMA 2.0 discovery](docs/standards/uma2-configuration.md)
- [SD-JWT VC issuer metadata](docs/standards/jwt-vc-issuer.md) with inline or referenced public keys

### Optional Client services

- The Client is private. Applications with a compatible private build can
  enable `well_known.client.enabled` to inject [Client readers and discovery services](docs/client.md)
  with or without a publication configuration.
- The bundle checks Core Wire API compatibility when enabling these services.
  They require PHP cURL and a separately installed `alianet/well-known-client`
  release compatible with Core 0.3.x.

## 0.2.0 — 2026-12-22

**Upgrade requirement** — Bundle 0.2.0 requires Core `^0.2.0`. See the
[release notes](docs/releases/0.2.0.md) for upgrade instructions.

### Document publishing

- Support ORD 1.18.0 configuration at `/.well-known/open-resource-discovery` (L2).
- Support traffic advice for prefetch proxies at `/.well-known/traffic-advice` (L2).
- Support Terraform remote service discovery and login metadata at `/.well-known/terraform.json` (L2).
- Support Tor relay RSA fingerprints and Ed25519 public master keys under `/.well-known/tor-relay/` (L2).
- Support Internet Computer custom domains at `/.well-known/ic-domains` (L2).
- Support CSV metadata location templates at `/.well-known/csvm` (L2).
- Support RFC 7072 reputation query templates at `/.well-known/repute-template` (L2).
- Support RFC 9511 probe descriptions at `/.well-known/probing.txt` (L2).
- Support static, dynamic and external publication of trust.txt.
- Support static, dynamic and external publication of dnt-policy.txt.
- Support static, dynamic and external TPCD files with deprecation warnings.
- Support static, dynamic and external Related Website Set files with deprecation warnings.
- Support static, dynamic and external Privacy Sandbox attestations with deprecation warnings.
- Support static, dynamic and external mud with withdrawal warnings in validate and doctor.
- Support static, dynamic and external http-opportunistic with withdrawal warnings.

### Application services

- Support dynamic and external STUN key services with application authorization.
- Route pki-validation to a tagged proof handler, a redirect base or an external owner.
- Support tagged OHTTP gateways, 307 redirects and external ownership.
- Route RFC 6920 requests to tagged handlers, redirect bases or external owners.
- Route Looking Glass v1 to tagged applications, local redirects or external owners.
- Support tagged WebRTC IdP script handlers, HTTPS redirects and external ownership.
- Add HOBA handlers, local POST redirects and external ownership.
- Support tagged genid handlers, checked redirect bases and external ownership.
- Support tagged EST applications, HTTPS redirects and external ownership.
- Connect cyclic trigger handlers by origin and support external ownership.
- Connect CMP handlers and temporary redirects to per-origin configuration.
- Configure BRSKI handlers, voucher delegation and external ownership.
- Map exact appspecific names to tagged stores or HTTPS destinations and support external ownership.
- Configure ACME HTTP-01 with a tagged challenge store, delegation or external ownership.
- Autoconfigure `well_known.service` providers and import their parameterized routes per origin with bounded body reads.

### External ownership

- Allow external Thread ownership without a Symfony route or file.
- Allow external ownership of CoRE Resource Directory simple registration without a Symfony route.
- Allow external Mercure hubs without creating routes or files.
- Validate external MASQUE ownership without generating routes or files.
- Support external EDHOC ownership without a route or file.
- Record external DOTS ownership without a Symfony route or file.
- Record CoAP-EAP ownership in external mode without routes or files.
- Record external CoAP WebSocket ownership without a route or file.
- Support external BACnet/WS discovery without routes or generated files.

### Registry, configuration and console

- Require Core `^0.2.0`. Projects that keep Core 0.1.x should stay on Bundle 0.1.x.
- Show IANA coverage in `well-known:list` and expand registration paths in `well-known:describe`.
- Check the guide index, shared guide text and README rows against installed Core during QA.
- Select endpoint defaults from Core and warn about unknown external or disabled IDs.
- Accept dynamic Matrix discovery fields alongside support for the existing inline syntax.
- Add catalog listing and description, read-only generation checks and manifest-based cleanup.

## 0.1.0 — 2026-12-18

### Added

- Integrate released Core ^0.1.0 with Symfony configuration and dependency injection.
- Configure disabled-by-default publications with static, dynamic, redirect and
  external modes, validation profiles and independent host scopes.
- Serve configured dynamic and redirect endpoints through a Symfony route import.
- Provide status, validate, doctor and generate commands, including strict
  validation and static publication previews.
- Expose offline authoring metadata combining Core schemas with Bundle options.
- Document manual installation, configuration, deployment and project policies.
