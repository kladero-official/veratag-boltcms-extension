<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class CachedRenderer
{
    public function __construct(public RendererRequirement $requirement, public string $digest, public string $bytes, public string $fetchedAt)
    {
        if (trim($bytes) === '' || strlen($bytes) > 1048576 || hash('sha256', $bytes) !== $digest) {
            throw IntegrationError::invalid('renderer content');
        }
    }
}
