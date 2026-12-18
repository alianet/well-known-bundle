<?php

declare(strict_types=1);

namespace Alianet\WellKnownBundle\Http;

use Alianet\WellKnown\Http\EndpointResult;
use Symfony\Component\HttpFoundation\Response;

final class EndpointResponseAdapter
{
    public static function toResponse(EndpointResult $result): Response
    {
        return new Response($result->body, $result->statusCode, $result->headers);
    }
}
