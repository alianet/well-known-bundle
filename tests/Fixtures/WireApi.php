<?php

declare(strict_types=1);

namespace Alianet\WellKnown\Wire;

// Presence checks only. The released Core does not yet include the reader API.
if (!interface_exists(WireParser::class)) {
    interface WireParser {}
}

if (!class_exists(ResponseHeaderPolicy::class)) {
    final class ResponseHeaderPolicy {}
}
