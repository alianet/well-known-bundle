# Flex recipe draft

Copy `alianet/well-known-bundle/<version>/` into a separate
[symfony/recipes-contrib pull request](https://github.com/symfony/recipes-contrib)
after confirming the first compatible published bundle version. The draft uses
`0.1` as a provisional recipe version. Test the recipe in a clean Symfony app
with Flex before submitting it.

The recipe installs an empty configuration. Applications can add the route
import from the [bundle README](../../README.md#http-routing) when enabling HTTP endpoints.
See the [Symfony recipe guidelines](https://github.com/symfony/recipes/blob/main/README.rst)
for the manifest format.

The empty recipe configuration uses the strict validation profile. For an
explicit local preview, set the profile under `when@dev` or `when@test`
in the application configuration. [Environment configuration](../../README.md#development-and-test-environments)
