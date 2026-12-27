<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\DependencyInjection;

use Alianet\WellKnownClient\Network\DnsExchange;
use Alianet\WellKnownClient\Result\ResultCode;
use SensitiveParameter;

if (!interface_exists(DnsExchange::class)) {
    return;
}

/** @internal No DNS server is selected on behalf of the application. */
final readonly class DisabledDnsExchange implements DnsExchange
{
    public function exchange(#[SensitiveParameter] string $query, int $deadlineNanoseconds): ResultCode
    {
        unset($query, $deadlineNanoseconds);

        return ResultCode::TransportDisabled;
    }
}
