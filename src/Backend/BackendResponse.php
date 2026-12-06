<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Backend;

final readonly class BackendResponse
{
    public function __construct(public int $status, public string $body, public ?string $transportError = null)
    {
    }

    public function ok(): bool
    {
        return $this->transportError === null && $this->status >= 200 && $this->status < 300;
    }
}
