# Internet Computer custom domains

Path `/.well-known/ic-domains`. **Core level L2**. Disabled by default.

[ICP Custom domains, steps 2 and 3](https://docs.internetcomputer.org/guides/frontends/custom-domains/) describe a public ownership file with one custom domain per line. Replace the examples with domains you control. Serve the file at the canister origin, which can differ from the listed domains. Verify the deployed file before registering. DNS setup, deployment, registration and TLS provisioning are separate steps.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/ic-domains.md) for validation and transport limits.

Save this in `config/packages/well_known.yaml`.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    ic-domains:
      enabled: false
      mode: static
      fields:
        domains:
          - 'app.example.com'
          - 'www.example.com'
```

Enable `static` for file generation or `dynamic` for GET and HEAD through the route loader. In `external` mode omit `fields`. The external server supplies the file and headers. The bundle creates no route or file. Redirect mode is unsupported.
