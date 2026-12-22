# Open Resource Discovery (ORD)

Path `/.well-known/open-resource-discovery`. **Core level L2**. Disabled by default.

[ORD 1.18.0](https://github.com/open-resource-discovery/specification/blob/v1.18.0/docs/spec-v1/index.md#ord-configuration-endpoint) lets clients find ORD documents and choose how to access them. Publish only public, tenant-independent metadata. Host the referenced documents separately and verify their permissions before enabling discovery.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/open-resource-discovery.md) for URL and access strategy rules. Serve the configuration as `application/json; charset=utf-8` with `Cache-Control: no-store`.

Save this in `config/packages/well_known.yaml`.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    open-resource-discovery:
      enabled: false
      mode: static
      fields:
        openResourceDiscoveryV1:
          documents:
            - url: /ord/apis.json
              accessStrategies:
                - type: open
```

Enable `static` for file generation or `dynamic` for GET and HEAD through the route loader. In `external` mode omit `fields`. The external server supplies the file and headers. The bundle creates no route or file. Redirect mode is unsupported.
