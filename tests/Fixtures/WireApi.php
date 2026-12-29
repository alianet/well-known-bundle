<?php

declare(strict_types=1);

namespace Alianet\WellKnown\Wire;

// Presence checks only. The released Core does not yet include the reader API.
if (!interface_exists(WireParser::class)) {
    interface WireParser {}
}

if (!class_exists(ResponseHeaderPolicy::class)) {
    final class ResponseHeaderPolicy
    {
        public static function forStandard(): void {}
    }
}

if (!class_exists(ParseLimits::class)) {
    enum HeaderValueComparison {}
    final class OpaqueFile
    {
        public static function retain(): void {}
    }
    final class ParseLimits {}
    final class ParseContext
    {
        public ParseLimits $limits;
    }
    final class JsonDocumentParser {}
    final class TextParser {}
    final class HeaderRule
    {
        public function matchesValues(): void {}
    }
    final class ParseResult
    {
        public function jwkSet(): void {}
    }
    final class JwkSetAssessment
    {
        public function keys(): void {}
    }
}
