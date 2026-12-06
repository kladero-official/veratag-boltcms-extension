<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class PushLogEntry
{
    public function __construct(public string $at, public string $instruction, public ?string $ref, public bool $ok, public ?string $message)
    {
    }
}
