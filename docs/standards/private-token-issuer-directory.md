# Privacy Pass issuer directory

Path `/.well-known/private-token-issuer-directory`. Clients discover the request URL and ordered public keys for Privacy Pass issuance.

Use a [Core version supporting RFC 9578](https://github.com/alianet/well-known/blob/HEAD/docs/standards/private-token-issuer-directory.md).
Replace the sample public point before enabling. Keep keys in preference order and retain base64url padding.
Serve the directory as `application/private-token-issuer-directory` over HTTPS with `Cache-Control: public, max-age=300`.

In `config/packages/well_known.yaml` start with the endpoint disabled.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    private-token-issuer-directory:
      enabled: false
      mode: static
      fields:
        issuer-request-uri: /request
        token-keys:
          - token-type: 1
            token-key: 'A6qHyiK-iwU3jrHHHvMgrXRuHTtii6ebmFn3QeCCVCo4VQLyXb9VKWw6VF44cnYKtw=='
```

After enabling, run `bin/console well-known:validate`. Generate the file in static mode
or set `mode: dynamic` to serve GET and HEAD through Symfony. For `mode: external`,
omit `fields` and configure the other service to serve the directory.
