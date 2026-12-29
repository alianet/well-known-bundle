<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Tests\Integration;

use Alianet\WellKnown\Wire;
use Alianet\WellKnownBundle\DependencyInjection\WellKnownExtension;
use Alianet\WellKnownBundle\Tests\Fixtures\ClientConsumer;
use Alianet\WellKnownBundle\Tests\Fixtures\TestKernel;
use Alianet\WellKnownClient\Network\ApprovedHop;
use Alianet\WellKnownClient\Network\DnsExchange;
use Alianet\WellKnownClient\Network\RequestBudget;
use Alianet\WellKnownClient\Reader\WellKnownReader;
use Alianet\WellKnownClient\Result\KeySelection;
use Alianet\WellKnownClient\Result\ResultCode;
use Alianet\WellKnownClient\Transport\SecuredTransport;
use Alianet\WellKnownClient\Transport\TransferUsage;
use Alianet\WellKnownClient\Transport\TransportResult;
use Composer\InstalledVersions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use SensitiveParameter;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\CacheWarmer\WarmableInterface;
use Symfony\Component\Routing\RouterInterface;

final class OfflineNetwork implements SecuredTransport, DnsExchange
{
    public static int $dns = 0;
    public static int $http = 0;
    public static string $lastHeader = 'AUTHORIZATION';

    public function exchange(#[SensitiveParameter] string $query, int $deadlineNanoseconds): ResultCode
    {
        unset($query, $deadlineNanoseconds);
        ++self::$dns;

        return ResultCode::TransportDisabled;
    }

    public function send(ApprovedHop $hop, RequestBudget $budget): TransportResult
    {
        unset($budget);
        ++self::$http;
        $headers = ['Content-Type' => ['Application/JSON']];
        if ($hop->uri() === 'https://marker.test:8443/keys') {
            $body = '{"keys":[{"kid":"F","kty":"future"},{"kid":"A","kty":"RSA","n":"AQ","e":"AQAB"},{"kid":"S","kty":"RSA","n":"AQ"}]}';
        } elseif ($hop->uri() === 'https://marker.test:8443/collision') {
            $body = '{"keys":[{"kid":"A","kty":"RSA","n":"AQ"},{"kid":"A","kty":"RSA","n":"AQ","e":"AQAB"}]}';
        } else {
            TestCase::assertSame('https://marker.test:8443/.well-known/matrix/client', $hop->uri());
            $body = '{"m.homeserver":{"base_url":"https://marker.test:8443"}}';
            $headers += [
                'Access-Control-Allow-Origin' => ['*'],
                'Access-Control-Allow-Methods' => ['POST', 'GET'],
                'Access-Control-Allow-Headers' => ['X-Requested-With, content-type', self::$lastHeader],
            ];
        }
        $length = \strlen($body);

        return TransportResult::response(200, $headers, $body, new TransferUsage(true, \count($headers), 256, $length, $length));
    }
}

// Explicit opt-in suite. Missing real dependencies must fail this run.
final class ClientWireTest extends TestCase
{
    private const string ORIGIN = 'https://marker.test:8443';

    public function testRealReaders(): void
    {
        self::assertTrue(\extension_loaded('curl'));
        foreach ([
            'alianet/well-known' => [Wire\JsonDocumentParser::class, Wire\HeaderRule::class, Wire\ParseResult::class],
            'alianet/well-known-client' => [WellKnownReader::class, KeySelection::class],
        ] as $package => $classes) {
            self::assertNotNull(InstalledVersions::getPrettyVersion($package));
            $path = InstalledVersions::getInstallPath($package);
            self::assertIsString($path);
            $root = realpath($path);
            self::assertIsString($root);
            foreach ($classes as $class) {
                $source = (new ReflectionClass($class))->getFileName();
                self::assertIsString($source);
                self::assertStringStartsWith($root . '/src/', $source);
            }
        }

        $this->application(__DIR__ . '/client-local.yaml', static function (TestKernel $kernel): void {
            $container = $kernel->getContainer();
            $router = $container->get('router');
            self::assertInstanceOf(RouterInterface::class, $router);
            self::assertInstanceOf(WarmableInterface::class, $router);
            $router->warmUp($kernel->getCacheDir());
            $router->getRouteCollection();
            self::assertFalse($container->initialized('test.reader'));
            self::assertSame([0, 0], [OfflineNetwork::$dns, OfflineNetwork::$http]);
            $client = $container->get('test.client');
            self::assertInstanceOf(ClientConsumer::class, $client);
            self::assertSame($container->get('test.reader'), $client->reader);
            self::assertSame([0, 0], [OfflineNetwork::$dns, OfflineNetwork::$http]);

            $set = $client->jwks->fetch(self::ORIGIN . '/keys');
            self::assertTrue($set->found());
            $assessment = $set->parser?->jwkSet();
            self::assertNotNull($assessment);
            $keys = $assessment->keys();
            self::assertCount(1, $keys);
            self::assertTrue($keys[0] === KeySelection::select($set, 'A', 'RS256')->key());
            foreach (['F', 'S'] as $kid) {
                $selection = KeySelection::select($set, $kid, 'RS256');
                self::assertSame(ResultCode::KeyIncompatible, $selection->code);
                self::assertNull($selection->key());
            }
            self::assertSame(ResultCode::KidNotFound, KeySelection::select($set, 'missing', 'RS256')->code);
            $collision = $client->jwks->fetch(self::ORIGIN . '/collision');
            $duplicate = KeySelection::select($collision, 'A', 'RS256');
            self::assertSame(ResultCode::KidDuplicate, $duplicate->code);
            self::assertNull($duplicate->key());

            foreach (['AUTHORIZATION' => [], 'X-Authorization' => [ResultCode::CorsMismatch]] as $header => $expected) {
                OfflineNetwork::$lastHeader = $header;
                $result = $client->reader->read('matrix/client', self::ORIGIN);
                self::assertTrue($result->found());
                self::assertNotNull($result->headers);
                self::assertSame('application/json', $result->headers->mediaType());
                self::assertSame($expected, array_column($result->headers->issues, 'code'));
            }
            self::assertSame([0, 4], [OfflineNetwork::$dns, OfflineNetwork::$http]);
            self::assertSame(ResultCode::DnsFailure, $client->mail->discover('marker.test')->error);
            self::assertSame([1, 4], [OfflineNetwork::$dns, OfflineNetwork::$http]);
        });
    }

    public function testPublicReaderRefusesRequests(): void
    {
        $this->application(__DIR__ . '/../tests/Fixtures/client.yaml', static function (TestKernel $kernel): void {
            $client = $kernel->getContainer()->get('test.client');
            self::assertInstanceOf(ClientConsumer::class, $client);
            self::assertSame(ResultCode::TransportDisabled, $client->jwks->fetch('https://site.example/keys')->transport);
            self::assertSame(ResultCode::TransportDisabled, $client->reader->read('matrix/client', 'https://site.example')->transport);
            self::assertSame(ResultCode::TransportDisabled, $client->mail->discover('site.example')->error);
        });
    }

    /** @return iterable<string, array{class-string}> */
    public static function incompleteWire(): iterable
    {
        yield 'header comparison' => [Wire\HeaderRule::class];
        yield 'JWKS assessment' => [Wire\ParseResult::class];
    }

    #[DataProvider('incompleteWire')]
    #[RunInSeparateProcess]
    public function testIncompleteWire(string $class): void
    {
        self::assertTrue(class_alias(self::class, $class));
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('header comparison');
        (new WellKnownExtension())->load([['client' => ['enabled' => true]]], new ContainerBuilder());
    }

    private function application(string $configuration, callable $check): void
    {
        $directory = sys_get_temp_dir() . '/wire-' . bin2hex(random_bytes(12));
        $kernel = new TestKernel($directory, $configuration, false, 'prod');
        try {
            $kernel->boot();
            $check($kernel);
        } finally {
            $kernel->shutdown();
            (new Filesystem())->remove($directory);
        }
    }
}
