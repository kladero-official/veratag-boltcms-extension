<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Persistence;

use VeraTag\Bolt\Domain\IntegrationError;

final readonly class Row
{
    /** @param array<string, mixed> $data Native DBAL row boundary. */
    public function __construct(private array $data)
    {
    }

    public function text(string $key): string
    {
        $value = $this->data[$key] ?? null;
        if (!is_string($value)) {
            throw new IntegrationError('veratag_invalid_stored_data', 'Invalid database field: ' . $key, 500);
        }
        return $value;
    }

    public function integer(string $key): int
    {
        $value = $this->data[$key] ?? null;
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && preg_match('/\A-?[0-9]+\z/D', $value) === 1) {
            $parsed = filter_var($value, FILTER_VALIDATE_INT);
            if (is_int($parsed)) {
                return $parsed;
            }
        }
        throw new IntegrationError('veratag_invalid_stored_data', 'Invalid database field: ' . $key, 500);
    }
    public function nullableText(string $key): ?string
    {
        if (!array_key_exists($key, $this->data)) {
            throw new IntegrationError('veratag_invalid_stored_data', 'Missing database field: ' . $key, 500);
        }
        return $this->data[$key] === null ? null : $this->text($key);
    }

    public function nullableBoolean(string $key): ?bool
    {
        if (!array_key_exists($key, $this->data)) {
            throw new IntegrationError('veratag_invalid_stored_data', 'Missing database field: ' . $key, 500);
        }
        return match ($this->data[$key]) {
            null => null, true, 1, '1' => true, false, 0, '0' => false,
            default => throw new IntegrationError('veratag_invalid_stored_data', 'Invalid database boolean: ' . $key, 500),
        };
    }
}
