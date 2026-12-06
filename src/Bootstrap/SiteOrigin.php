<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Bootstrap;

use VeraTag\Bolt\Domain\IntegrationError;

final readonly class SiteOrigin
{
    public function __construct(private string $configured)
    {
    }

    public function valid(): bool
    {
        $parts = parse_url($this->configured);
        return $parts !== false && ($parts['scheme'] ?? null) === 'https' && isset($parts['host']) && !isset($parts['path']) && !isset($parts['query']) && !isset($parts['fragment']) && !isset($parts['user']) && !isset($parts['pass']) && filter_var($this->configured, FILTER_VALIDATE_URL) !== false;
    }

    public function url(): string
    {
        if (!$this->valid()) {
            throw new IntegrationError('veratag_site_origin', 'Configure the canonical HTTPS site URL without a trailing slash.', 500);
        }
        return $this->configured;
    }
}
