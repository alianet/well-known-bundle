# GNAP authorization server discovery for resource servers

Path `/.well-known/gnap-as-rs`. Resource servers use this document to discover the authorization server's GNAP endpoints and capabilities.

Use a [Core version supporting RFC 9767](https://github.com/alianet/well-known/blob/HEAD/docs/standards/gnap-as-rs.md).
Set the grant request URL to the one used by clients on the discovery origin.
Use HTTPS URLs without fragments. Omit unsupported features and empty lists.
Serve the document as `application/json` with `Cache-Control: no-store`.

In `config/packages/well_known.yaml` start with the endpoint disabled.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    gnap-as-rs:
      enabled: false
      mode: static
      fields:
        grant_request_endpoint: https://example.com/grant
        token_formats_supported: [jwt-signed]
        key_proofs_supported: [httpsig]
```

After enabling, run `bin/console well-known:validate`. Generate the file in static mode
or set `mode: dynamic` to serve GET and HEAD through Symfony. For `mode: external`,
omit `fields` and configure the other service to serve the document.
