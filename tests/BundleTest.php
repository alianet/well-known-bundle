<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests;

use Alianet\WellKnown\Document\InvalidDocument;
use Alianet\WellKnown\Document\Standard;
use Alianet\WellKnown\Http\EndpointContext;
use Alianet\WellKnown\StaticPublishing\PublicationPlan;
use Alianet\WellKnown\Wire\ResponseHeaderPolicy;
use Alianet\WellKnown\Wire\WireParser;
use Alianet\WellKnownBundle\Configuration\ConfiguredPublications;
use Alianet\WellKnownBundle\Tests\Fixtures\ChallengeStore;
use Alianet\WellKnownBundle\Tests\Fixtures\ClientConsumer;
use Alianet\WellKnownBundle\Tests\Fixtures\TestKernel;
use Alianet\WellKnownBundle\WellKnownBundle;
use Alianet\WellKnownClient\Reader\WellKnownReader;
use Alianet\WellKnownClient\Result\ResultCode;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\CacheWarmer\WarmableInterface;
use Symfony\Component\Routing\RouterInterface;

final class BundleTest extends TestCase
{
    /** @return iterable<string, array{Standard}> */
    public static function documentStandards(): iterable
    {
        foreach (Standard::cases() as $standard) {
            yield $standard->value => [$standard];
        }
    }

    #[DataProvider('documentStandards')]
    public function testDocumentThroughSymfony(Standard $standard): void
    {
        [$origin, $settings] = GuideExample::load($standard->value);
        $settings['enabled'] = true;
        $settings['mode'] = 'dynamic';
        $this->withApplication([
            'origin' => $origin,
            'endpoints' => [$standard->value => $settings],
        ], static function (TestKernel $kernel) use ($origin, $standard): void {
            $url = $origin . $standard->path();
            $response = $kernel->handle(Request::create($url));
            self::assertSame(200, $response->getStatusCode());
            $publications = $kernel->getContainer()->get('test.well_known');
            self::assertInstanceOf(ConfiguredPublications::class, $publications);
            $expected = $publications->createResolver()->resolve(new EndpointContext($origin, 'GET', $standard->path()));
            self::assertNotNull($expected);
            self::assertSame($expected->body, $response->getContent());
            // Symfony prepares bare text responses with its default UTF-8 charset.
            $type = $expected->headers['Content-Type'];
            if ($type === ['text/plain']) {
                $type = ['text/plain; charset=UTF-8'];
            }
            self::assertSame($type, $response->headers->all('Content-Type'));
            self::assertSame($expected->headers['Access-Control-Allow-Origin'] ?? [], $response->headers->all('Access-Control-Allow-Origin'));
            $head = $kernel->handle(Request::create($url, 'HEAD'));
            self::assertSame(200, $head->getStatusCode());
            self::assertSame('', $head->getContent());
        });
    }

    public function testTpcdOnlyServesTheRegisteredFile(): void
    {
        $body = '{"FirstPartyOptOutPercentage":0,"other":true}';
        $this->withApplication([
            'origin' => 'https://example.com',
            'endpoints' => ['tpcd/grace-period.json' => [
                'enabled' => true,
                'mode' => 'dynamic',
                'fields' => ['mediaType' => 'application/json', 'content' => $body],
            ]],
        ], static function (TestKernel $kernel) use ($body): void {
            $base = 'https://example.com/.well-known/tpcd';
            self::assertSame($body, $kernel->handle(Request::create($base . '/grace-period.json'))->getContent());
            foreach (['', '/', '/other.json'] as $suffix) {
                self::assertSame(404, $kernel->handle(Request::create($base . $suffix))->getStatusCode());
            }
        });
    }

    /** @return iterable<string, array{array{}|null}> */
    public static function inactiveConfigurations(): iterable
    {
        yield 'configuration omitted' => [null];
        yield 'empty configuration' => [[]];
    }

    /** @param array{}|null $configuration */
    #[DataProvider('inactiveConfigurations')]
    public function testApplicationBootsWithoutPublishingResources(?array $configuration): void
    {
        $this->withApplication($configuration, static function (TestKernel $kernel, string $directory): void {
            $kernel->boot();

            self::assertInstanceOf(WellKnownBundle::class, $kernel->getBundle('WellKnownBundle'));
            $router = $kernel->getContainer()->get('router');
            self::assertInstanceOf(RouterInterface::class, $router);
            self::assertCount(0, $router->getRouteCollection());

            foreach (['security.txt', 'acme-challenge/token', 'appspecific/com.example', 'ashrae', 'brski/requestvoucher', 'cmp', 'est/cacerts', 'genid/node', 'pki-validation/ca.txt', 'ni/sha-256-32/f4OxZQ', 'ohttp-gateway', 'stun-key', 'hoba/getchal', 'idp-proxy/default', 'looking-glass/v1/cmd', 'coap', 'coap-eap', 'cyclic-trigger/go', 'dots', 'dots/hb', 'mercure', 'mercure/subscriptions', 'masque', 'masque/ip/%2A/%2A/', 'masque/udp/example.org/443/', 'edhoc', 'rd', 'thread', 'unknown'] as $path) {
                $response = $kernel->handle(Request::create('/.well-known/' . $path));
                self::assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
            }

            self::assertDirectoryDoesNotExist($directory . '/public/.well-known');
        });
    }

    /** @return iterable<string, array{string, bool}> */
    public static function clientConfigurations(): iterable
    {
        yield 'Client only' => ['client.yaml', false];
        yield 'Client and publishing' => ['client_and_publication.yaml', true];
    }

    #[DataProvider('clientConfigurations')]
    #[RunInSeparateProcess]
    public function testOptionalClientServices(string $fixture, bool $publish): void
    {
        $installed = class_exists(WellKnownReader::class);
        if (!$installed) {
            require __DIR__ . '/Fixtures/ClientApi.php';
            require __DIR__ . '/Fixtures/WireApi.php';
        } elseif (!interface_exists(WireParser::class) || !class_exists(ResponseHeaderPolicy::class)) {
            $this->expectException(InvalidConfigurationException::class);
            $this->expectExceptionMessage('WireParser and ResponseHeaderPolicy');
        }

        $this->withApplication(__DIR__ . '/Fixtures/' . $fixture, static function (TestKernel $kernel, string $directory) use ($publish, $installed): void {
            $kernel->boot();
            $container = $kernel->getContainer();
            $router = $container->get('router');
            self::assertInstanceOf(RouterInterface::class, $router);
            self::assertInstanceOf(WarmableInterface::class, $router);
            $router->warmUp($kernel->getCacheDir());
            $routes = $router->getRouteCollection();
            self::assertCount($publish ? 5 : 4, $routes);
            self::assertFalse($container->initialized('test.client'));
            self::assertFalse($container->initialized('test.reader'));
            $client = $container->get('test.client');
            self::assertInstanceOf(ClientConsumer::class, $client);
            self::assertSame($client->reader, $container->get('test.reader'));
            self::assertNotSame($client->calendar, $client->contacts);
            if ($installed) {
                self::assertSame(ResultCode::TransportDisabled, $client->reader->read('security.txt', 'https://site.example')->transport);
            }
            $publications = $container->get('test.well_known');
            self::assertInstanceOf(ConfiguredPublications::class, $publications);
            self::assertCount($publish ? 1 : 0, $publications->staticPublications());
            self::assertCount($publish ? 1 : 0, iterator_to_array($publications->httpRoutes()));
            $response = $kernel->handle(Request::create('http://localhost:8080/.well-known/change-password'));
            self::assertSame($publish ? 302 : 404, $response->getStatusCode());
            self::assertDirectoryDoesNotExist($directory . '/public/.well-known');
        }, debug: false, environment: 'prod');
    }

    public function testClientDoesNotChangeOAuthPublication(): void
    {
        $options = [[], ['client' => ['enabled' => false]]];
        if (class_exists(WellKnownReader::class) && interface_exists(WireParser::class)) {
            $options[] = ['client' => ['enabled' => true]];
        }

        foreach ($options as $option) {
            $static = $this->oauthPublication($option, 'static', 'books:read');
            self::assertNotEmpty($static);
            self::assertSame($static, $this->oauthPublication($option, 'dynamic', 'books:read'));
            if (!interface_exists(WireParser::class)) {
                continue;
            }

            foreach (['static', 'dynamic'] as $mode) {
                try {
                    $this->oauthPublication($option, $mode, 'books read');
                    self::fail('Published an invalid scope.');
                } catch (InvalidDocument $error) {
                    self::assertSame('scopes_supported.0', $error->issue->path);
                }
            }
        }
    }

    public function testStunKeyDispatch(): void
    {
        $this->withApplication(__DIR__ . '/Fixtures/stun.yaml', static function (TestKernel $kernel): void {
            $path = '/.well-known/stun-key?service=stun&name=turn1%40example.com';
            $url = 'https://as.example' . $path;
            $server = ['SSL_CLIENT_VERIFY' => 'SUCCESS', 'SSL_CLIENT_S_DN_CN' => 'turn1@example.com'];
            $denied = $kernel->handle(Request::create($url, server: ['HTTP_SSL_CLIENT_VERIFY' => 'SUCCESS']));
            self::assertSame(403, $denied->getStatusCode());
            self::assertSame('', $denied->getContent());
            $result = $kernel->handle(Request::create($url, server: $server));
            self::assertSame(200, $result->getStatusCode());
            self::assertSame('application/json', $result->headers->get('Content-Type'));
            self::assertTrue($result->headers->hasCacheControlDirective('no-store'));
            self::assertStringContainsString('"enc":"A256GCM"', (string) $result->getContent());
            self::assertSame('', $kernel->handle(Request::create($url, 'HEAD', server: $server))->getContent());
            self::assertSame(405, $kernel->handle(Request::create($url, 'POST', server: $server))->getStatusCode());
            foreach (['external.example', 'as.example:8443', 'other.example'] as $host) {
                self::assertSame(404, $kernel->handle(Request::create('https://' . $host . $path, server: $server))->getStatusCode());
            }
        });
    }

    public function testCyclicTriggerDispatch(): void
    {
        $this->withApplication(__DIR__ . '/Fixtures/cyclic-trigger.yaml', static function (TestKernel $kernel): void {
            $path = '/.well-known/cyclic-trigger/go';
            $url = 'https://jobs.example' . $path;
            $server = ['CONTENT_TYPE' => 'application/json'];
            $response = $kernel->handle(Request::create($url, 'POST', server: $server, content: '{}'));
            self::assertSame(200, $response->getStatusCode());
            self::assertSame('{}', $response->getContent());
            self::assertSame('application/json', $response->headers->get('Content-Type'));
            foreach (['GET', 'HEAD'] as $method) {
                self::assertSame(405, $kernel->handle(Request::create($url, $method))->getStatusCode());
            }
            $invalid = $kernel->handle(Request::create($url, 'POST', server: $server, content: '[]'));
            self::assertSame('{"fault":"Invalid trigger request."}', $invalid->getContent());
            $failed = $kernel->handle(Request::create('https://busy.example' . $path, 'POST', server: $server, content: '{}'));
            self::assertSame(200, $failed->getStatusCode());
            self::assertSame('{"fault":"Trigger unavailable."}', $failed->getContent());
            foreach (['jobs.example:8443', 'external.example', 'unknown.example'] as $host) {
                $request = Request::create('https://' . $host . $path, 'POST', server: $server, content: '{}');
                self::assertSame(404, $kernel->handle($request)->getStatusCode());
            }
        });
    }

    public function testLookingGlassDispatch(): void
    {
        $this->withApplication(__DIR__ . '/Fixtures/looking-glass.yaml', static function (TestKernel $kernel): void {
            $base = 'https://lg.example/.well-known/looking-glass/v1/';
            $get = $kernel->handle(Request::create($base . 'SHOW/route/2001:DB8::/48?protocol=2,1'));
            self::assertSame(200, $get->getStatusCode());
            self::assertStringContainsString('show\/route 2001:db8:: 48 2,1', (string) $get->getContent());
            self::assertSame('application/json', $get->headers->get('Content-Type'));
            self::assertTrue($get->headers->hasCacheControlDirective('no-store'));
            self::assertSame('', $kernel->handle(Request::create($base . 'ping/localhost', 'HEAD'))->getContent());
            self::assertSame(405, $kernel->handle(Request::create($base . 'cmd', 'POST'))->getStatusCode());
            self::assertSame(400, $kernel->handle(Request::create($base . 'cmd?router=x%3Bid'))->getStatusCode());
            foreach (['cmd/', 'unknown', 'ping/x%3Bid', 'ping/x%2Fy'] as $bad) {
                $missing = $kernel->handle(Request::create($base . $bad . '?unsafe=1'));
                self::assertSame(404, $missing->getStatusCode());
                self::assertFalse($missing->headers->has('Location'));
            }
            foreach (['other.example', 'lg.example:8443', 'external.example'] as $host) {
                self::assertSame(404, $kernel->handle(Request::create('https://' . $host . '/.well-known/looking-glass/v1/cmd'))->getStatusCode());
            }
            $redirect = $kernel->handle(Request::create('https://redirect.example/.well-known/looking-glass/v1/routers/1?random=x'));
            self::assertSame(307, $redirect->getStatusCode());
            self::assertSame('/diagnostics/v1/routers/1', $redirect->headers->get('Location'));
        });
    }

    public function testIdpProxyDispatch(): void
    {
        $this->withApplication(__DIR__ . '/Fixtures/idp-proxy.yaml', static function (TestKernel $kernel): void {
            $base = 'https://auth.example/.well-known/idp-proxy/';
            $get = $kernel->handle(Request::create($base . 'v2?script=unsafe'));
            self::assertSame(200, $get->getStatusCode());
            self::assertSame('void 0;', $get->getContent());
            self::assertStringStartsWith('text/javascript', (string) $get->headers->get('Content-Type'));
            self::assertTrue($get->headers->hasCacheControlDirective('no-store'));
            self::assertSame('void 1;', $kernel->handle(Request::create($base))->getContent());
            self::assertSame('', $kernel->handle(Request::create($base . 'v2', 'HEAD'))->getContent());
            self::assertSame(405, $kernel->handle(Request::create($base . 'v2', 'POST'))->getStatusCode());
            foreach ([rtrim($base, '/'), $base . 'v2/', $base . 'v%32'] as $alias) {
                $missing = $kernel->handle(Request::create($alias . '?q=unsafe'));
                self::assertSame(404, $missing->getStatusCode());
                self::assertSame('', $missing->getContent());
                self::assertFalse($missing->headers->has('Location'));
            }
            foreach (['default', 'v2/child', 'v%2f2'] as $protocol) {
                self::assertSame(404, $kernel->handle(Request::create($base . $protocol))->getStatusCode());
            }
            foreach (['other.example', 'auth.example:8443', 'external.example'] as $host) {
                self::assertSame(404, $kernel->handle(Request::create('https://' . $host . '/.well-known/idp-proxy/v2'))->getStatusCode());
            }
            $redirect = $kernel->handle(Request::create('https://redirect.example/.well-known/idp-proxy/default?unsafe=1'));
            self::assertSame(307, $redirect->getStatusCode());
            self::assertSame('https://scripts.example/idp.js', $redirect->headers->get('Location'));
        });
    }

    public function testHobaDispatch(): void
    {
        $this->withApplication(__DIR__ . '/Fixtures/hoba.yaml', static function (TestKernel $kernel): void {
            $base = 'https://auth.example/.well-known/hoba/';
            $result = $kernel->handle(Request::create($base . 'getchal', 'POST'));
            self::assertSame(200, $result->getStatusCode());
            self::assertSame('YWJj', $result->getContent());
            self::assertTrue($result->headers->hasCacheControlDirective('no-store'));
            foreach (['GET', 'HEAD', 'PUT'] as $method) {
                self::assertSame(405, $kernel->handle(Request::create($base . 'getchal', $method))->getStatusCode());
            }
            self::assertSame(404, $kernel->handle(Request::create($base . 'unknown', 'POST'))->getStatusCode());
            foreach (['external.example', 'auth.example:8443', 'other.example'] as $host) {
                self::assertSame(404, $kernel->handle(Request::create('https://' . $host . '/.well-known/hoba/getchal', 'POST'))->getStatusCode());
            }
            $form = 'pub=' . urlencode("-----BEGIN PUBLIC KEY-----\nMAA=\n-----END PUBLIC KEY-----");
            $registration = $kernel->handle(Request::create($base . 'register', 'POST', content: $form));
            self::assertSame('regok', $registration->headers->get('Hobareg'));
            self::assertSame(403, $kernel->handle(Request::create($base . 'logout', 'POST'))->getStatusCode());
            $server = ['HTTP_AUTHORIZATION' => 'HOBA result="YQ.Yg.Yw.ZA"'];
            self::assertSame(204, $kernel->handle(Request::create($base . 'logout', 'POST', server: $server))->getStatusCode());
            $redirect = $kernel->handle(Request::create('https://redirect.example/.well-known/hoba/getchal?ignored=1', 'POST'));
            self::assertSame(307, $redirect->getStatusCode());
            self::assertSame('/auth/getchal', $redirect->headers->get('Location'));
        });
    }

    public function testOhttpGatewayDispatch(): void
    {
        $this->withApplication(__DIR__ . '/Fixtures/ohttp.yaml', static function (TestKernel $kernel): void {
            $url = 'https://data.example/.well-known/ohttp-gateway';
            $accept = ['HTTP_ACCEPT' => 'application/ohttp-keys'];
            foreach (['GET', 'HEAD'] as $method) {
                $keys = $kernel->handle(Request::create($url, $method, server: $accept));
                self::assertSame(200, $keys->getStatusCode());
                self::assertSame('application/ohttp-keys', $keys->headers->get('Content-Type'));
                self::assertTrue($keys->headers->hasCacheControlDirective('no-store'));
                self::assertSame($method === 'HEAD' ? '' : Fixtures\OhttpApplication::KEYS, $keys->getContent());
            }
            $type = ['CONTENT_TYPE' => 'message/ohttp-req'];
            $bytes = "request\0bytes";
            $response = $kernel->handle(Request::create($url, 'POST', server: $type, content: $bytes));
            self::assertSame(200, $response->getStatusCode());
            self::assertSame('message/ohttp-res', $response->headers->get('Content-Type'));
            self::assertSame(strrev($bytes), $response->getContent());
            self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
            self::assertSame(415, $kernel->handle(Request::create($url, 'POST', content: $bytes))->getStatusCode());
            self::assertSame(413, $kernel->handle(Request::create($url, 'POST', server: $type, content: str_repeat('x', 1048577)))->getStatusCode());
            self::assertSame(405, $kernel->handle(Request::create($url, 'DELETE'))->getStatusCode());
            foreach (['external', 'unknown'] as $host) {
                self::assertSame(404, $kernel->handle(Request::create(str_replace('data.', $host . '.', $url)))->getStatusCode());
            }
            $target = str_replace('data.', 'redirect.', $url);
            $redirect = $kernel->handle(Request::create($target, 'POST', server: $type, content: $bytes));
            self::assertSame(307, $redirect->getStatusCode());
            self::assertSame('/gateway', $redirect->headers->get('Location'));
        });
    }

    public function testNiDispatch(): void
    {
        $this->withApplication(__DIR__ . '/Fixtures/ni.yaml', static function (TestKernel $kernel): void {
            $base = 'https://data.example/.well-known/ni/';
            $path = 'sha-256-32/f4OxZQ';
            $get = $kernel->handle(Request::create($base . $path . '?ct=application%2Foctet-stream'));
            self::assertSame(200, $get->getStatusCode());
            self::assertSame('Hello World!', $get->getContent());
            self::assertSame('application/octet-stream', $get->headers->get('Content-Type'));
            self::assertSame('', $kernel->handle(Request::create($base . $path, 'HEAD'))->getContent());
            self::assertSame(405, $kernel->handle(Request::create($base . $path, 'POST'))->getStatusCode());
            foreach (['sha256/f4OxZQ', 'sha-256/f4OxZQ', 'sha-256-32/f4OxZ!', 'sha-256-32/AAAAAA'] as $invalid) {
                self::assertSame(404, $kernel->handle(Request::create($base . $invalid))->getStatusCode());
            }
            $bad = $kernel->handle(Request::create($base . 'sha-256-32/BBBBBA'));
            self::assertSame(500, $bad->getStatusCode());
            self::assertSame('', $bad->getContent());
            foreach (['external.example', 'other.example', 'data.example:8080'] as $host) {
                self::assertSame(404, $kernel->handle(Request::create('https://' . $host . '/.well-known/ni/' . $path))->getStatusCode());
            }
            $redirect = $kernel->handle(Request::create('https://redirect.example/.well-known/ni/' . $path . '?ignored=1'));
            self::assertSame(307, $redirect->getStatusCode());
            self::assertSame('/objects/' . $path, $redirect->headers->get('Location'));
        });
    }

    public function testPkiValidationDispatch(): void
    {
        $this->withApplication(__DIR__ . '/Fixtures/pki-validation.yaml', static function (TestKernel $kernel): void {
            $base = 'https://data.example/.well-known/pki-validation/';
            $get = $kernel->handle(Request::create($base . 'ca.txt'));
            self::assertSame(200, $get->getStatusCode());
            self::assertSame('challenge123', $get->getContent());
            self::assertSame('text/plain; charset=UTF-8', $get->headers->get('Content-Type'));
            self::assertSame('', $kernel->handle(Request::create($base . 'ca.txt', 'HEAD'))->getContent());
            self::assertSame(405, $kernel->handle(Request::create($base . 'ca.txt', 'POST'))->getStatusCode());
            foreach (['missing', 'wrong', '.hidden', 'a..b', 'a/b', 'a%2fb', '%63a.txt'] as $name) {
                self::assertSame(404, $kernel->handle(Request::create($base . $name))->getStatusCode(), $name);
            }
            foreach (['external.example', 'other.example'] as $host) {
                self::assertSame(404, $kernel->handle(Request::create('https://' . $host . '/.well-known/pki-validation/ca.txt'))->getStatusCode());
            }
            $redirect = $kernel->handle(Request::create('https://redirect.example/.well-known/pki-validation/ca.txt?ignored=1'));
            self::assertSame(307, $redirect->getStatusCode());
            self::assertSame('/proofs/ca.txt', $redirect->headers->get('Location'));
        });
    }

    public function testGenidDispatch(): void
    {
        $this->withApplication(__DIR__ . '/Fixtures/genid.yaml', static function (TestKernel $kernel): void {
            $base = 'https://data.example/.well-known/genid/';
            $get = $kernel->handle(Request::create($base . 'node'));
            self::assertSame(200, $get->getStatusCode());
            self::assertSame('[]', $get->getContent());
            self::assertSame('application/ld+json', $get->headers->get('Content-Type'));
            self::assertSame('', $kernel->handle(Request::create($base . 'node', 'HEAD'))->getContent());
            self::assertSame(405, $kernel->handle(Request::create($base . 'node', 'POST'))->getStatusCode());
            self::assertSame(404, $kernel->handle(Request::create($base . 'missing'))->getStatusCode());
            foreach (['external.example', 'other.example'] as $host) {
                self::assertSame(404, $kernel->handle(Request::create('https://' . $host . '/.well-known/genid/node'))->getStatusCode());
            }
            $redirect = $kernel->handle(Request::create('https://redirect.example/.well-known/genid/node?ignored=1'));
            self::assertSame(303, $redirect->getStatusCode());
            self::assertSame('/rdf/node', $redirect->headers->get('Location'));
        });
    }

    public function testEstDispatch(): void
    {
        $this->withApplication(__DIR__ . '/Fixtures/est.yaml', static function (TestKernel $kernel): void {
            $base = 'https://registrar.example/.well-known/est';
            $url = $base . '/devices/simpleenroll';
            $server = ['CONTENT_TYPE' => 'application/pkcs10'];
            $challenge = $kernel->handle(Request::create($url, 'POST', server: $server, content: 'MAA='));
            self::assertSame(401, $challenge->getStatusCode());
            self::assertSame('Bearer realm="CA"', $challenge->headers->get('WWW-Authenticate'));
            $server['HTTP_AUTHORIZATION'] = 'Bearer sample';
            $response = $kernel->handle(Request::create($url, 'POST', server: $server, content: 'MAA='));
            self::assertSame(200, $response->getStatusCode());
            self::assertSame('MAA=', $response->getContent());
            self::assertSame('application/pkcs7-mime; smime-type=certs-only', $response->headers->get('Content-Type'));
            self::assertStringNotContainsString('Bearer sample', (string) $response);
            self::assertSame(404, $kernel->handle(Request::create($base))->getStatusCode());
            self::assertSame(200, $kernel->handle(Request::create($base . '/cacerts'))->getStatusCode());
            self::assertSame('', $kernel->handle(Request::create($base . '/cacerts', 'HEAD'))->getContent());
            self::assertSame(405, $kernel->handle(Request::create($url, 'HEAD'))->getStatusCode());
            self::assertSame(415, $kernel->handle(Request::create($url, 'POST', content: '{}'))->getStatusCode());
            $large = Request::create($url, 'POST', server: $server, content: str_repeat('a', 1048577));
            self::assertSame(413, $kernel->handle($large)->getStatusCode());
            foreach (['/other/cacerts', '/cacerts/csrattrs', '/devices/unknown', '/%64evices/cacerts'] as $suffix) {
                self::assertSame(404, $kernel->handle(Request::create($base . $suffix))->getStatusCode());
            }
            foreach (['registrar.example:8443', 'external.example', 'unknown.example'] as $host) {
                self::assertSame(404, $kernel->handle(Request::create('https://' . $host . '/.well-known/est/cacerts'))->getStatusCode());
            }
            $target = str_replace('registrar.example', 'redirect.example', $url);
            $redirect = $kernel->handle(Request::create($target . '?ignored', 'POST', server: $server, content: 'MAA='));
            self::assertSame(307, $redirect->getStatusCode());
            self::assertSame($url, $redirect->headers->get('Location'));
        });
    }

    public function testCmpDispatch(): void
    {
        $this->withApplication(__DIR__ . '/Fixtures/cmp.yaml', static function (TestKernel $kernel): void {
            $base = 'https://registrar.example/.well-known/cmp';
            $url = $base . '/p/devices/certification';
            $server = ['CONTENT_TYPE' => 'application/pkixcmp'];
            $response = $kernel->handle(Request::create($url, 'POST', server: $server, content: "\0\xff"));
            self::assertSame(200, $response->getStatusCode());
            self::assertSame("\xff\0\xff", $response->getContent());
            self::assertSame('application/pkixcmp', $response->headers->get('Content-Type'));
            self::assertSame(405, $kernel->handle(Request::create($base))->getStatusCode());
            self::assertSame(405, $kernel->handle(Request::create($url, 'HEAD'))->getStatusCode());
            self::assertSame(415, $kernel->handle(Request::create($url, 'POST', content: '{}'))->getStatusCode());
            $large = Request::create($url, 'POST', server: $server, content: str_repeat('a', 1048577));
            self::assertSame(413, $kernel->handle($large)->getStatusCode());
            foreach (['/p/other', '/p/devices/ir', '/other', '/p/%64evices'] as $suffix) {
                self::assertSame(404, $kernel->handle(Request::create($base . $suffix))->getStatusCode());
            }
            foreach (['registrar.example:8443', 'external.example', 'unknown.example'] as $host) {
                self::assertSame(404, $kernel->handle(Request::create('https://' . $host . '/.well-known/cmp'))->getStatusCode());
            }
            $target = str_replace('registrar.example', 'redirect.example', $url);
            $redirect = $kernel->handle(Request::create($target . '?ignored', 'POST', server: $server, content: 'x'));
            self::assertSame(307, $redirect->getStatusCode());
            self::assertSame($url, $redirect->headers->get('Location'));
        });
    }

    public function testBrskiDispatch(): void
    {
        $this->withApplication(__DIR__ . '/Fixtures/brski.yaml', static function (TestKernel $kernel): void {
            $prefix = '/.well-known/brski/';
            $base = 'https://registrar.example' . $prefix;
            $server = ['CONTENT_TYPE' => 'application/voucher-cms+json'];
            $url = $base . 'requestvoucher';
            $post = Request::create($url, 'POST', server: $server, content: "\x00\xff");
            $response = $kernel->handle($post);
            self::assertSame(200, $response->getStatusCode());
            self::assertSame("voucher\x00\xff", $response->getContent());
            self::assertSame('application/voucher-cms+json', $response->headers->get('Content-Type'));
            self::assertSame(405, $kernel->handle(Request::create($url))->getStatusCode());
            self::assertSame(415, $kernel->handle(Request::create($url, 'POST', content: '{}'))->getStatusCode());
            $large = Request::create($url, 'POST', server: $server, content: str_repeat('a', 1048577));
            self::assertSame(413, $kernel->handle($large)->getStatusCode());
            self::assertSame('{}', $kernel->handle(Request::create($base . 'wrappedcacerts'))->getContent());
            self::assertSame('', $kernel->handle(Request::create($base . 'wrappedcacerts', 'HEAD'))->getContent());
            foreach (['', 'unknown', 'requestvoucher/foo', 'RequestVoucher', '%72equestvoucher'] as $name) {
                self::assertSame(404, $kernel->handle(Request::create($base . $name))->getStatusCode());
            }
            foreach (['registrar.example:8443', 'external.example', 'unknown.example'] as $host) {
                self::assertSame(404, $kernel->handle(Request::create('https://' . $host . $prefix . 'requestvoucher'))->getStatusCode());
            }
            $target = 'https://redirect.example' . $prefix;
            $redirect = $kernel->handle(Request::create($target . 'requestvoucher?ignored', 'POST', server: $server, content: 'cms'));
            self::assertSame(307, $redirect->getStatusCode());
            self::assertSame($url, $redirect->headers->get('Location'));
            self::assertSame(404, $kernel->handle(Request::create($target . 'wrappedcacerts'))->getStatusCode());
        });
    }

    public function testAppSpecificDispatch(): void
    {
        $this->withApplication(__DIR__ . '/Fixtures/appspecific.yaml', static function (TestKernel $kernel): void {
            $prefix = '/.well-known/appspecific/';
            $base = 'https://client.example' . $prefix;
            $name = 'com.example.info.json';
            $get = $kernel->handle(Request::create($base . $name));
            self::assertSame(200, $get->getStatusCode());
            self::assertSame('{}', $get->getContent());
            self::assertSame('application/json', $get->headers->get('Content-Type'));
            self::assertSame('', $kernel->handle(Request::create($base . $name, 'HEAD'))->getContent());
            self::assertSame(405, $kernel->handle(Request::create($base . $name, 'PUT'))->getStatusCode());
            self::assertSame(413, $kernel->handle(Request::create($base . $name, content: 'x'))->getStatusCode());
            foreach (['', 'com.example.missing', 'org.other', 'Com.example.info.json', 'com%2eexample.info.json', $name . '/x'] as $bad) {
                self::assertSame(404, $kernel->handle(Request::create($base . $bad))->getStatusCode());
            }
            foreach (['client.example:8443', 'external.example', 'unknown.example'] as $host) {
                self::assertSame(404, $kernel->handle(Request::create('https://' . $host . $prefix . $name))->getStatusCode());
            }
            $redirect = $kernel->handle(Request::create('https://redirect.example' . $prefix . $name . '?unused'));
            self::assertSame(302, $redirect->getStatusCode());
            self::assertSame('https://files.redirect.example' . $prefix . $name, $redirect->headers->get('Location'));
        });
    }

    public function testAcmeDispatch(): void
    {
        $this->withApplication(__DIR__ . '/Fixtures/acme.yaml', static function (TestKernel $kernel): void {
            $prefix = '/.well-known/acme-challenge/';
            $base = 'http://example.org' . $prefix;
            $token = ChallengeStore::TOKEN;
            $request = Request::create($base . $token);
            $result = $kernel->handle($request);
            self::assertSame(200, $result->getStatusCode());
            self::assertSame($token . '.' . str_repeat('A', 43), $result->getContent());
            self::assertSame('application/octet-stream', $result->headers->get('Content-Type'));
            self::assertFalse($request->attributes->has('token'));
            self::assertSame([], $request->attributes->get('_route_params'));
            self::assertSame('', $kernel->handle(Request::create($base . $token, 'HEAD'))->getContent());
            self::assertSame(405, $kernel->handle(Request::create($base . $token, 'PUT'))->getStatusCode());
            foreach (['', '..', 'a/b', '%2F', str_repeat('A', 256), strtolower($token), $token . '/bad'] as $bad) {
                $missing = $kernel->handle(Request::create($base . $bad));
                self::assertSame(404, $missing->getStatusCode());
                self::assertSame('', $missing->getContent());
            }
            foreach (['other.example', 'external.example', 'unknown.example'] as $host) {
                $response = $kernel->handle(Request::create('https://' . $host . $prefix . $token));
                self::assertSame(404, $response->getStatusCode());
                self::assertSame('', $response->getContent());
            }
            $redirect = $kernel->handle(Request::create('https://redirect.example' . $prefix . $token . '?unused'));
            self::assertSame(302, $redirect->getStatusCode());
            self::assertSame('https://validation.example' . $prefix . $token, $redirect->headers->get('Location'));
            self::assertSame('application route', $kernel->handle(Request::create($base . 'application-token'))->getContent());
        });
    }

    public function testServiceDispatchUsesRawPathAndFullOrigin(): void
    {
        $this->withApplication(__DIR__ . '/Fixtures/services.yaml', static function (TestKernel $kernel): void {
            $base = 'https://first.example/.well-known/est/test/';
            $get = $kernel->handle(Request::create($base . '%61'));
            self::assertSame(200, $get->getStatusCode());
            self::assertSame('a', $get->getContent());
            self::assertSame('application/octet-stream', $get->headers->get('Content-Type'));
            $post = $kernel->handle(Request::create(
                $base . 'abc',
                'POST',
                server: ['HTTP_X_TEST' => 'header', 'CONTENT_TYPE' => 'application/octet-stream'],
                content: "\0\xff",
            ));
            self::assertSame(202, $post->getStatusCode());
            self::assertSame("abcheader\0\xff", $post->getContent());
            self::assertSame(413, $kernel->handle(Request::create($base . 'a', 'POST', content: 'abc'))->getStatusCode());
            self::assertSame(405, $kernel->handle(Request::create($base . 'a', 'DELETE'))->getStatusCode());
            self::assertSame('', $kernel->handle(Request::create($base . 'a', 'HEAD'))->getContent());
            foreach (['error', 'cookie'] as $name) {
                $error = $kernel->handle(Request::create($base . $name));
                self::assertSame(500, $error->getStatusCode());
                self::assertSame('', $error->getContent());
                self::assertFalse($error->headers->has('Set-Cookie'));
            }
            foreach (['%2561', '%2e.', '%00', '%2f', 'foo/bar', '123'] as $name) {
                self::assertSame(404, $kernel->handle(Request::create($base . $name))->getStatusCode());
            }
            foreach (['second.example' => 200, 'third.example' => 404, 'first.example:8443' => 404] as $host => $code) {
                $url = 'https://' . $host . '/.well-known/est/test/a';
                self::assertSame($code, $kernel->handle(Request::create($url))->getStatusCode());
            }
        });
    }

    public function testApplicationRejectsUnsupportedConfiguration(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('routes');

        $this->withApplication(['routes' => []], static function (TestKernel $kernel): void {
            $kernel->boot();
        });
    }

    public function testYamlResolvesParametersAndKeepsDomainsIsolated(): void
    {
        $fixture = __DIR__ . '/Fixtures/well_known.yaml';
        $this->withApplication($fixture, static function (TestKernel $kernel, string $directory): void {
            $kernel->boot();
            $service = $kernel->getContainer()->get('test.well_known');
            self::assertInstanceOf(ConfiguredPublications::class, $service);

            $static = $service->staticPublications();
            self::assertSame($directory . '/public/first', $static['https://first-site.example']['output_directory']);
            self::assertSame(
                ['gpc' => true, 'lastUpdate' => '2025-01-01'],
                $static['https://first-site.example']['documents']->documents['gpc.json']->fields,
            );
            self::assertSame([], $static['https://second.example']['documents']->documents);
            $plan = PublicationPlan::fromConfiguration(
                $static['https://first-site.example']['documents'],
                'https://first-site.example',
            );
            self::assertArrayHasKey('.well-known/gpc.json', $plan->files);
            self::assertDirectoryDoesNotExist($directory . '/public/first');

            $resolver = $service->createResolver();
            $first = 'https://first-site.example';
            $second = 'https://second.example';
            $path = '/.well-known/change-password';
            $firstRedirect = $resolver->resolve(new EndpointContext($first, 'GET', $path));
            $secondRedirect = $resolver->resolve(new EndpointContext($second, 'GET', $path));
            self::assertSame(['/account/password'], $firstRedirect?->headers['Location']);
            self::assertSame(['/settings/password'], $secondRedirect?->headers['Location']);
            self::assertNull($resolver->resolve(new EndpointContext('https://unknown.example', 'GET', $path)));
            self::assertNull($resolver->resolve(new EndpointContext($second, 'GET', '/.well-known/matrix/server')));
            $matrix = $resolver->resolve(new EndpointContext($first, 'GET', '/.well-known/matrix/server'));
            self::assertSame('{"m.server":"first-site.example:8448"}', $matrix?->body);
            self::assertNull($resolver->resolve(new EndpointContext($first, 'GET', '/.well-known/carddav')));
            self::assertNull(
                $resolver->resolve(new EndpointContext($first, 'GET', '/.well-known/acme-challenge/token')),
            );
            self::assertNull($resolver->resolve(new EndpointContext($first, 'GET', '/.well-known/gpc.json')));

            $query = 'resource=acct%3Aalice%40example.com';
            $firstRecord = $resolver->resolve(new EndpointContext($first, 'GET', '/.well-known/webfinger', $query));
            $secondRecord = $resolver->resolve(new EndpointContext($second, 'GET', '/.well-known/webfinger', $query));
            self::assertStringContainsString('https://first-site.example/profile', $firstRecord->body ?? '');
            self::assertStringContainsString('https://second.example/profile', $secondRecord->body ?? '');
            self::assertStringNotContainsString('second.example', $firstRecord->body ?? '');
        });
    }

    public function testUnknownProviderIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('tagged WebFinger provider');

        $this->withApplication([
            'hosts' => ['example.com' => ['endpoints' => [
                'webfinger' => ['enabled' => true, 'mode' => 'dynamic', 'provider' => 'unknown.provider'],
            ]]],
        ], static function (TestKernel $kernel): void {
            $kernel->boot();
            $service = $kernel->getContainer()->get('test.well_known');
            self::assertInstanceOf(ConfiguredPublications::class, $service);
            $service->createResolver();
        });
    }

    public function testRouteTargetOnAnotherDomainIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('configured origin');

        $this->withApplication(__DIR__ . '/Fixtures/cross_host.yaml', static function (TestKernel $kernel): void {
            $kernel->boot();
            $service = $kernel->getContainer()->get('test.well_known');
            self::assertInstanceOf(ConfiguredPublications::class, $service);
            $service->createResolver();
        });
    }

    public function testExpiredSecurityTxtDoesNotBreakOtherRoutes(): void
    {
        $this->withApplication([
            'origin' => 'https://example.com',
            'endpoints' => [
                'security.txt' => ['enabled' => true, 'mode' => 'dynamic', 'fields' => [
                    'contact' => ['mailto:security@example.com'],
                    'expires' => '2000-01-01T00:00:00Z',
                ]],
                'gpc.json' => ['enabled' => true, 'mode' => 'dynamic', 'fields' => [
                    'gpc' => true,
                    'lastUpdate' => '2025-01-01',
                ]],
            ],
        ], static function (TestKernel $kernel): void {
            foreach (['GET', 'HEAD'] as $method) {
                $response = $kernel->handle(Request::create('https://example.com/.well-known/security.txt', $method));
                self::assertSame(503, $response->getStatusCode());
                self::assertSame('', $response->getContent());
                self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
            }

            $response = $kernel->handle(Request::create('https://example.com/.well-known/gpc.json'));
            self::assertSame(200, $response->getStatusCode());
        });
    }

    public function testWarmRoutingServesCoreHttpResults(): void
    {
        $this->withApplication(__DIR__ . '/Fixtures/http.yaml', static function (TestKernel $kernel): void {
            $kernel->boot();
            $router = $kernel->getContainer()->get('router');
            self::assertInstanceOf(WarmableInterface::class, $router);
            $router->warmUp($kernel->getCacheDir());
            self::assertFileExists($kernel->getCacheDir() . '/url_matching_routes.php');
            self::assertFileExists($kernel->getCacheDir() . '/url_generating_routes.php');
            $kernel->shutdown();
            $kernel->boot();

            $origin = 'https://first-site.example';
            $webFinger = $origin . '/.well-known/webfinger';
            $query = '?resource=acct:alice+tag@example.com&rel=profile-page&rel=other';
            $get = $kernel->handle(Request::create($webFinger . $query));
            self::assertSame(200, $get->getStatusCode());
            self::assertSame('*', $get->headers->get('Access-Control-Allow-Origin'));
            self::assertSame('application/jrd+json', $get->headers->get('Content-Type'));
            self::assertStringContainsString('acct:alice+tag@example.com', (string) $get->getContent());
            self::assertStringContainsString('https://first-site.example/profile', (string) $get->getContent());

            $head = $kernel->handle(Request::create($webFinger . $query, 'HEAD'));
            self::assertSame(200, $head->getStatusCode());
            self::assertSame('', $head->getContent());
            self::assertSame($get->headers->get('Content-Type'), $head->headers->get('Content-Type'));
            self::assertSame($get->headers->get('Cache-Control'), $head->headers->get('Cache-Control'));
            self::assertSame('*', $head->headers->get('Access-Control-Allow-Origin'));

            $duplicate = $kernel->handle(Request::create($webFinger . $query . '&resource=acct:other@example.com'));
            self::assertSame(400, $duplicate->getStatusCode());
            $post = $kernel->handle(Request::create($webFinger, 'POST'));
            self::assertSame(405, $post->getStatusCode());
            self::assertSame('GET, HEAD', $post->headers->get('Allow'));
            self::assertSame('*', $post->headers->get('Access-Control-Allow-Origin'));

            $second = $kernel->handle(Request::create('https://second.example/.well-known/webfinger' . $query));
            self::assertSame(200, $second->getStatusCode());
            self::assertStringContainsString('https://second.example/profile', (string) $second->getContent());

            $catalog = $origin . '/.well-known/api-catalog';
            $link = '<https://first-site.example:443/.well-known/api-catalog>; rel="api-catalog"';
            foreach (['GET', 'HEAD'] as $method) {
                $response = $kernel->handle(Request::create($catalog, $method));
                self::assertSame(200, $response->getStatusCode());
                self::assertSame($link, $response->headers->get('Link'));
                self::assertSame(
                    'application/linkset+json; profile="https://www.rfc-editor.org/info/rfc9727"',
                    $response->headers->get('Content-Type'),
                );
                self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
                if ($method === 'HEAD') {
                    self::assertSame('', $response->getContent());
                } else {
                    self::assertStringContainsString('https://first-site.example/api', (string) $response->getContent());
                }
            }

            $matrix = $kernel->handle(Request::create($origin . '/.well-known/matrix/client', 'OPTIONS'));
            self::assertSame(204, $matrix->getStatusCode());
            self::assertSame('', $matrix->getContent());
            self::assertSame('*', $matrix->headers->get('Access-Control-Allow-Origin'));
            self::assertSame('GET, HEAD, OPTIONS', $matrix->headers->get('Access-Control-Allow-Methods'));

            $redirect = $kernel->handle(Request::create($origin . '/.well-known/change-password'));
            self::assertSame(302, $redirect->getStatusCode());
            self::assertSame('/account/password', $redirect->headers->get('Location'));
        }, debug: false);
    }

    public function testOnlyConfiguredPathsMatchAndApplicationRoutesWin(): void
    {
        $this->withApplication(__DIR__ . '/Fixtures/http.yaml', static function (TestKernel $kernel): void {
            $origin = 'https://first-site.example';
            $documents = [
                $origin . '/.well-known/oauth-authorization-server/tenant/a' => $origin . '/tenant/a/',
                $origin . '/tenant/a/.well-known/openid-configuration' => $origin . '/tenant/a/',
                $origin . '/.well-known/oauth-protected-resource/api' => $origin . '/api',
                'https://second.example/.well-known/oauth-authorization-server' => 'https://second.example',
            ];
            foreach ($documents as $uri => $identifier) {
                $response = $kernel->handle(Request::create($uri));
                self::assertSame(200, $response->getStatusCode(), $uri);
                self::assertStringContainsString('"' . $identifier . '"', (string) $response->getContent());
            }

            foreach (['matrix/server', 'acme-challenge/application-token'] as $path) {
                $response = $kernel->handle(Request::create($origin . '/.well-known/' . $path));
                self::assertSame(200, $response->getStatusCode());
                self::assertSame('application route', $response->getContent());
            }

            $unmatched = [
                $origin . '/.well-known/acme-challenge/other-token',
                $origin . '/.well-known/gpc.json',
                $origin . '/.well-known/carddav',
                $origin . '/.well-known/oauth-authorization-server',
                $origin . '/.well-known/oauth-authorization-server/tenant%2Fa',
                $origin . '/.well-known/oauth-protected-resource/other',
                $origin . '/.well-known/openid-configuration/tenant/a',
                'https://second.example/.well-known/matrix/client',
                'https://first-site.example.untrusted.test/.well-known/webfinger',
                'https://first-site.example:8443/.well-known/webfinger',
                'http://first-site.example/.well-known/webfinger',
            ];
            foreach ($unmatched as $uri) {
                self::assertSame(404, $kernel->handle(Request::create($uri))->getStatusCode(), $uri);
            }
        });
    }

    public function testDisabledHostEndpointDoesNotInheritAnEnabledRedirect(): void
    {
        $this->withApplication([
            'origin' => 'https://first-site.example',
            'endpoints' => [
                'change-password' => ['enabled' => true, 'mode' => 'redirect', 'location' => '/account/password'],
            ],
            'hosts' => [
                'second.example' => ['endpoints' => ['change-password' => ['mode' => 'redirect']]],
            ],
        ], static function (TestKernel $kernel): void {
            $path = '/.well-known/change-password';
            $first = $kernel->handle(Request::create('https://first-site.example' . $path));
            self::assertSame(Response::HTTP_FOUND, $first->getStatusCode());
            self::assertSame('/account/password', $first->headers->get('Location'));

            $second = $kernel->handle(Request::create('https://second.example' . $path));
            self::assertSame(Response::HTTP_NOT_FOUND, $second->getStatusCode());
            self::assertFalse($second->headers->has('Location'));
        }, debug: false);
    }

    public function testIpv6KernelRoutingUsesCoreOriginIdentity(): void
    {
        $previousProxies = Request::getTrustedProxies();
        $previousHeaders = Request::getTrustedHeaderSet() & 63;
        try {
            Request::setTrustedProxies(['192.0.2.1'], Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO);
            foreach ([true, false] as $debug) {
                foreach (['http', 'https'] as $scheme) {
                    $defaultPort = $scheme === 'https' ? 443 : 80;
                    $expanded = '[2001:0db8:0000:0000:0000:0000:0000:0001]';
                    $this->withApplication([
                        'validation_profile' => 'development',
                        'origin' => $scheme . '://' . $expanded . ':' . $defaultPort,
                        'endpoints' => [
                            'change-password' => ['enabled' => true, 'mode' => 'redirect', 'location' => '/first'],
                        ],
                        'hosts' => [
                            '[2001:db8::2]' => ['endpoints' => [
                                'change-password' => ['enabled' => true, 'mode' => 'redirect', 'location' => '/second'],
                            ]],
                            '[2001:db8::1]:8443' => ['endpoints' => [
                                'change-password' => ['enabled' => true, 'mode' => 'redirect', 'location' => '/port'],
                            ]],
                            '[2001:db8::3]' => ['endpoints' => [
                                'change-password' => ['mode' => 'redirect'],
                            ]],
                        ],
                    ], static function (TestKernel $kernel) use ($scheme, $defaultPort, $expanded): void {
                        $path = '/.well-known/change-password';
                        foreach ([$expanded, '[2001:db8::1]', '[2001:DB8::1]:' . $defaultPort] as $host) {
                            $response = $kernel->handle(Request::create($scheme . '://' . $host . $path));
                            self::assertSame(302, $response->getStatusCode());
                            self::assertSame('/first', $response->headers->get('Location'));
                        }
                        foreach (['[2001:0db8:0:0:0:0:0:2]' => '/second', '[2001:db8::1]:8443' => '/port'] as $host => $location) {
                            $response = $kernel->handle(Request::create('https://' . $host . $path));
                            self::assertSame(302, $response->getStatusCode());
                            self::assertSame($location, $response->headers->get('Location'));
                        }
                        foreach ([$scheme . '://[2001:db8::4]', 'https://[2001:db8::3]', $scheme . '://[2001:db8::1]:8080', 'https://unknown.example', 'https://192.0.2.4'] as $origin) {
                            $response = $kernel->handle(Request::create($origin . $path));
                            self::assertSame(404, $response->getStatusCode(), $origin);
                            self::assertFalse($response->headers->has('Location'));
                        }
                        self::assertSame(404, $kernel->handle(Request::create($scheme . '://[2001:db8::1]/.well-known/gpc.json'))->getStatusCode());
                        $forwarded = [
                            'HTTP_X_FORWARDED_HOST' => '[2001:db8::1]',
                            'HTTP_X_FORWARDED_PROTO' => $scheme,
                            'HTTP_X_FORWARDED_PORT' => (string) $defaultPort,
                        ];
                        foreach (['192.0.2.1' => 302, '192.0.2.2' => 404] as $remote => $status) {
                            $request = Request::create('https://backend.test' . $path, server: $forwarded + ['REMOTE_ADDR' => $remote]);
                            self::assertSame($status, $kernel->handle($request)->getStatusCode());
                        }
                    }, debug: $debug);
                }
            }
        } finally {
            Request::setTrustedProxies($previousProxies, $previousHeaders);
        }
    }

    public function testEnvironmentProfileAndTrustedProxyOriginSelection(): void
    {
        $previousOrigin = $_SERVER['WELL_KNOWN_ORIGIN'] ?? null;
        $previousProxies = Request::getTrustedProxies();
        $previousHeaders = Request::getTrustedHeaderSet() & 63;
        $previousHosts = Request::getTrustedHosts();
        $_SERVER['WELL_KNOWN_ORIGIN'] = 'http://localhost:8085';

        try {
            $fixture = __DIR__ . '/Fixtures/local_origins.yaml';
            foreach (['dev', 'test'] as $environment) {
                $this->withApplication($fixture, static function (TestKernel $kernel): void {
                    $path = '/.well-known/apple-app-site-association';
                    $origin = 'http://localhost:8085';
                    self::assertSame(200, $kernel->handle(Request::create($origin . $path))->getStatusCode());
                    $caldav = '/.well-known/caldav';
                    $redirect = $kernel->handle(Request::create($origin . $caldav, 'PROPFIND'));
                    self::assertSame(307, $redirect->getStatusCode());
                    self::assertSame('/servlet/caldav', $redirect->headers->get('Location'));
                    self::assertTrue($redirect->headers->hasCacheControlDirective('no-cache'));
                    self::assertSame('', $redirect->getContent());
                    $wrongPort = Request::create('http://localhost:8086' . $caldav, 'PROPFIND');
                    self::assertSame(404, $kernel->handle($wrongPort)->getStatusCode());
                    self::assertSame(
                        404,
                        $kernel->handle(Request::create('http://localhost:8086' . $path))->getStatusCode(),
                    );
                    $injected = Request::create($origin . $path);
                    $injected->headers->set('Host', 'localhost@evil.test');
                    self::assertSame(400, $kernel->handle($injected)->getStatusCode());
                    $forwarded = [
                        'HTTP_X_FORWARDED_HOST' => 'localhost',
                        'HTTP_X_FORWARDED_PORT' => '8085',
                        'HTTP_X_FORWARDED_PROTO' => 'http',
                    ];
                    $url = 'https://localhost' . $path;
                    $spoof = Request::create($url, server: $forwarded + ['REMOTE_ADDR' => '192.0.2.2']);
                    self::assertSame(404, $kernel->handle($spoof)->getStatusCode());
                    $backend = 'https://backend.test' . $path;
                    $hostSpoof = Request::create($backend, server: $forwarded + ['REMOTE_ADDR' => '192.0.2.2']);
                    self::assertSame(400, $kernel->handle($hostSpoof)->getStatusCode());
                    $proxy = Request::create($backend, server: $forwarded + ['REMOTE_ADDR' => '192.0.2.1']);
                    self::assertSame(200, $kernel->handle($proxy)->getStatusCode());
                    $otherPort = Request::create($backend, server: [
                        'HTTP_X_FORWARDED_PORT' => '8086',
                        'REMOTE_ADDR' => '192.0.2.1',
                    ] + $forwarded);
                    self::assertSame(404, $kernel->handle($otherPort)->getStatusCode());
                }, environment: $environment);
            }

            $this->expectException(InvalidDocument::class);
            $this->withApplication($fixture, static function (TestKernel $kernel): void {
                $kernel->boot();
                $publications = $kernel->getContainer()->get('test.well_known');
                self::assertInstanceOf(ConfiguredPublications::class, $publications);
                $publications->createResolver();
            }, debug: false, environment: 'prod');
        } finally {
            if ($previousOrigin === null) {
                unset($_SERVER['WELL_KNOWN_ORIGIN']);
            } else {
                $_SERVER['WELL_KNOWN_ORIGIN'] = $previousOrigin;
            }
            Request::setTrustedProxies($previousProxies, $previousHeaders);
            Request::setTrustedHosts($previousHosts);
        }
    }

    /** @param array<string, mixed> $options */
    private function oauthPublication(array $options, string $mode, string $scope): string
    {
        $origin = 'https://site.example';
        $id = 'oauth-authorization-server';
        $body = '';
        $this->withApplication($options + [
            'origin' => $origin,
            'endpoints' => [$id => ['enabled' => true, 'mode' => $mode, 'fields' => [
                'issuer' => $origin,
                'authorization_endpoint' => $origin . '/authorize',
                'token_endpoint' => $origin . '/token',
                'response_types_supported' => ['code'],
                'scopes_supported' => [$scope],
            ]]],
        ], static function (TestKernel $kernel) use ($mode, $origin, $id, &$body): void {
            $kernel->boot();
            $publisher = $kernel->getContainer()->get('test.well_known');
            self::assertInstanceOf(ConfiguredPublications::class, $publisher);
            $path = '.well-known/' . $id;
            if ($mode === 'static') {
                $documents = $publisher->staticPublications()[$origin]['documents'];
                $body = PublicationPlan::fromConfiguration($documents, $origin)->files[$path]->body;
                self::assertCount(0, iterator_to_array($publisher->httpRoutes()));
                return;
            }

            self::assertCount(1, iterator_to_array($publisher->httpRoutes()));
            $response = $kernel->handle(Request::create($origin . '/' . $path), catch: false);
            self::assertSame(200, $response->getStatusCode());
            $body = $response->getContent();
            self::assertIsString($body);
        }, debug: false, environment: 'prod');

        return $body;
    }

    /**
     * @param array<string, mixed>|string|null $configuration
     * @param callable(TestKernel, string): void $test
     */
    private function withApplication(
        array|string|null $configuration,
        callable $test,
        bool $debug = true,
        string $environment = 'test',
    ): void {
        $filesystem = new Filesystem();
        $directory = sys_get_temp_dir() . '/well-known-bundle-' . bin2hex(random_bytes(12));
        $filesystem->mkdir($directory . '/public');
        // A debug kernel can export verbosity to subsequent isolated PHPUnit processes.
        $restoreVerbosity = !isset($_ENV['SHELL_VERBOSITY']) && !isset($_SERVER['SHELL_VERBOSITY']);
        $verbosity = getenv('SHELL_VERBOSITY');
        $kernel = new TestKernel($directory, $configuration, $debug, $environment);
        $previousHandler = set_exception_handler(null);
        restore_exception_handler();

        try {
            $test($kernel, $directory);
        } finally {
            $kernel->shutdown();
            if ($restoreVerbosity) {
                unset($_ENV['SHELL_VERBOSITY'], $_SERVER['SHELL_VERBOSITY']);
                if (\function_exists('putenv')) {
                    putenv($verbosity === false ? 'SHELL_VERBOSITY' : 'SHELL_VERBOSITY=' . $verbosity);
                }
            }
            // Some FrameworkBundle versions register a process-wide exception handler on boot.
            $currentHandler = set_exception_handler(null);
            restore_exception_handler();
            if ($currentHandler !== $previousHandler) {
                restore_exception_handler();
            }
            $filesystem->remove($directory);
        }
    }
}
