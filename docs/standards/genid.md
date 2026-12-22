# RDF Skolem IRIs

Path `/.well-known/genid/{id}` resolves a public identifier minted for an RDF blank node.
The service is disabled by default and creates no static file.

Install Core with genid support and import the bundle routes. Implement
`Alianet\WellKnown\Http\GenidHandler` and enable the endpoint when ready.

```yaml
services:
    app.genid:
        class: App\RdfLookup
        tags: ['well_known.service']

well_known:
    origin: https://data.example
    endpoints:
        genid: {enabled: false, mode: dynamic, provider: app.genid}
```

In dynamic mode, look up the trusted origin and case-sensitive ID together.
Return a GenidDescription for 200, a safe target string for 303 or null
for 404. GET and HEAD are supported over HTTP and HTTPS in all profiles.

Use `{enabled: true, mode: redirect, location: /rdf}` to send every ID
to `/rdf/{id}` without forwarding the query. Use a safe local path or
HTTPS DNS URL without a query as the base. The destination handles misses.
Use `{enabled: true, mode: external}` to leave routing to another server.
Static mode is unsupported.

See the [Core guide](https://github.com/alianet/well-known/blob/HEAD/docs/standards/genid.md) for handler examples and limits.
