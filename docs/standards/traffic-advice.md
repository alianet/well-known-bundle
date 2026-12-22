# Traffic advice for prefetch proxies

Path `/.well-known/traffic-advice`. **Core level L2**. Disabled by default.

[Traffic Advice](https://buettner.github.io/private-prefetch-proxy/traffic-advice.html) is a provisional proposal dated 12 May 2022. This example asks prefetch proxies to send half their traffic and asks a specific agent to stop. Agents decide whether to comply. Serve the UTF-8 array directly with `application/trafficadvice+json` and no redirect.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/traffic-advice.md) for selector precedence and validation rules.

Save this in `config/packages/well_known.yaml`.

```yaml
well_known:
  origin: https://example.com
  output_directory: '%kernel.project_dir%/public'
  state_directory: '%kernel.project_dir%/var/well-known'
  endpoints:
    traffic-advice:
      enabled: false
      mode: static
      fields:
        entries:
          - user_agent: prefetch-proxy
            fraction: 0.5
          - user_agent: ExampleProxy
            disallow: true
```

Enable `static` for file generation or `dynamic` for GET and HEAD through the route loader. In `external` mode omit `fields`. The external server supplies the file and headers. The bundle creates no route or file. Redirect mode is unsupported.
