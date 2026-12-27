<?php

declare(strict_types=1);

// Constructor doubles for isolated container tests without the optional Composer package.

namespace Alianet\WellKnownClient\Result;

enum ResultCode: string
{
    case TransportDisabled = 'transport_disabled';
}

final readonly class ReadResult
{
    public function __construct(public ?ResultCode $transport) {}
}

namespace Alianet\WellKnownClient\Network;

use Alianet\WellKnownClient\Result\ResultCode;

interface DnsExchange
{
    public function exchange(string $query, int $deadlineNanoseconds): string|ResultCode;
}

final class BoundedDnsResolver
{
    public function __construct(public DnsExchange $exchange) {}
}

final class DestinationPolicy
{
    private function __construct(public BoundedDnsResolver $resolver) {}

    public static function publicHttps(BoundedDnsResolver $resolver): self
    {
        return new self($resolver);
    }
}

namespace Alianet\WellKnownClient\Reader;

use Alianet\WellKnownClient\Network\DestinationPolicy;
use Alianet\WellKnownClient\Result\ReadResult;
use LogicException;

final class WellKnownReader
{
    public function __construct(public DestinationPolicy $policy) {}

    public function read(string $id, string $origin): ReadResult
    {
        throw new LogicException('Unexpected document read.');
    }
}

class ReaderConsumer
{
    public function __construct(public WellKnownReader $reader) {}
}

final class SecurityTxtReader extends ReaderConsumer {}

final class AppleAssociationReader extends ReaderConsumer {}

final class AssetLinksReader extends ReaderConsumer {}

final class JwksReader extends ReaderConsumer {}

namespace Alianet\WellKnownClient\Discovery;

use Alianet\WellKnown\Http\Route;
use Alianet\WellKnownClient\Network\BoundedDnsResolver;
use Alianet\WellKnownClient\Reader\ReaderConsumer;
use Alianet\WellKnownClient\Reader\WellKnownReader;

final class OpenIdDiscovery extends ReaderConsumer {}

final class OAuthServerDiscovery extends ReaderConsumer {}

final class OAuthResourceDiscovery extends ReaderConsumer {}

final class ChangePasswordDiscovery extends ReaderConsumer {}

final class WebFingerDiscovery extends ReaderConsumer {}

class DnsConsumer
{
    public function __construct(public WellKnownReader $reader, public BoundedDnsResolver $dns) {}
}

final class MtaStsDiscovery extends DnsConsumer {}

final class AtprotoDiscovery extends DnsConsumer {}

final class DavDiscovery
{
    public function __construct(public WellKnownReader $reader, public BoundedDnsResolver $dns, public Route $route) {}
}
