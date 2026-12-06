<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Backend;

use VeraTag\Bolt\Domain\JsonValue;

final readonly class BackendRequest
{
    public function __construct(public HttpMethod $method, public string $endpoint, public string $credential, public ?JsonValue $body = null)
    {
    }
}
