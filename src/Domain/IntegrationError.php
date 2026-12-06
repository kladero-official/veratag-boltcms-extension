<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

use RuntimeException;

final class IntegrationError extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $httpStatus = 400,
        public readonly string $source = 'local-plugin',
    ) {
        parent::__construct($message);
    }

    public static function invalid(string $field): self
    {
        return new self('veratag_invalid_payload', 'Invalid or missing field: ' . $field . '.');
    }
}
