<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class Issue
{
    public function __construct(public ?int $id, public string $reason, public string $impact, public string $message, public ?string $detectedAt, public JsonValue $json)
    {
    }
}
