# Application-specific files

Path `/.well-known/appspecific/{name}` serves a file for one explicitly configured reverse DNS name.

Install Core with appspecific support and import the bundle routes. Configure
each name separately. Keep the endpoint disabled until the store is ready.

```yaml
well_known:
    origin: https://client.example
    endpoints:
        appspecific:
            enabled: false
            mode: dynamic
            files:
                com.example.info.json: app.files
```

Implement `Alianet\WellKnown\Http\AppSpecificStore` in app.files and tag
the service `well_known.service` or use autoconfiguration. Return an
`AppSpecificFile` with public bytes and a supported media type for the
exact origin and name. Return null for missing files. Keep file storage
outside the public tree and never build filesystem paths from requests.

For `mode: redirect`, replace each service ID in files with a separate
HTTPS origin such as `https://files.client.example`. The 302 keeps the
exact path and drops the query. Confirm the application accepts delegation.
For `mode: external`, omit files. The bundle adds no route. Static mode
is unsupported. Unknown names have no bundle route. Strict mode requires
HTTPS and development and testing also accept local HTTP.

[Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/appspecific.md)
