# Terraform remote service discovery

Path `/.well-known/terraform.json`. **Core level L2**. Disabled by default.

[Terraform discovery](https://developer.hashicorp.com/terraform/internals/remote-service-discovery) maps versioned service IDs to base URLs. Terraform resolves relative URLs against the final discovery URL after redirects. Only advertise trusted endpoints. Terraform may send credentials to them. The [login protocol](https://developer.hashicorp.com/terraform/internals/login-protocol) uses a public client ID and OAuth endpoint URLs. Never put secrets in this file.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/terraform.json.md) for validation and transport limits.

Save this in `config/packages/well_known.yaml`.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    terraform.json:
      enabled: false
      mode: static
      fields:
        services:
          modules.v1: '../modules/v1/'
          providers.v1: 'https://registry.example.com/v1/'
          login.v1:
            client: terraform-cli
            authz: /oauth/authorize
            token: /oauth/token
            ports: [10000, 10010]
```

Enable `static` for file generation or `dynamic` for GET and HEAD through the route loader. In `external` mode omit `fields`. The external server supplies the file and headers. The bundle creates no route or file. Redirect mode is unsupported.
