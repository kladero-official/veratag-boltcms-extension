<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class SettingsUpdate
{
    public function __construct(
        public ?string $apiKey,
    ) {
    }
}
