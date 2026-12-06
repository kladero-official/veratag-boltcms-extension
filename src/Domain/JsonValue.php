<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

use stdClass;

final readonly class JsonValue implements \JsonSerializable
{
    /** @param array<string|int, self>|string|int|float|bool|null $value */
    private function __construct(public JsonKind $kind, private array|string|int|float|bool|null $value)
    {
    }

    // Native JSON values are untyped at the decoder boundary.
    public static function fromNative(mixed $value): self
    {
        if ($value instanceof stdClass) {
            $members = [];
            foreach (get_object_vars($value) as $key => $entry) {
                $members[$key] = self::fromNative($entry);
            }
            return new self(JsonKind::Object, $members);
        }
        if (is_array($value) && array_is_list($value)) {
            return new self(JsonKind::List, array_map(self::fromNative(...), $value));
        }
        if (is_string($value) || is_int($value) || (is_float($value) && is_finite($value)) || is_bool($value) || $value === null) {
            return new self(JsonKind::Scalar, $value);
        }
        throw IntegrationError::invalid('JSON value');
    }

    /** @param array<string|int, self> $members */
    public static function object(array $members): self
    {
        return new self(JsonKind::Object, $members);
    }

    /** @param list<self> $members */
    public static function list(array $members): self
    {
        return new self(JsonKind::List, $members);
    }

    public static function scalar(string|int|float|bool|null $value): self
    {
        return new self(JsonKind::Scalar, $value);
    }

    /** @return array<string|int, self> */
    public function members(): array
    {
        if ($this->kind !== JsonKind::Object || !is_array($this->value)) {
            throw IntegrationError::invalid('object');
        }
        return $this->value;
    }

    /** @return list<self> */
    public function elements(): array
    {
        if ($this->kind !== JsonKind::List || !is_array($this->value) || !array_is_list($this->value)) {
            throw IntegrationError::invalid('list');
        }
        return $this->value;
    }

    public function get(string $key): self
    {
        $members = $this->members();
        if (!array_key_exists($key, $members)) {
            throw IntegrationError::invalid($key);
        }
        return $members[$key];
    }

    public function optional(string $key): ?self
    {
        return $this->members()[$key] ?? null;
    }

    public function isNull(): bool
    {
        return $this->kind === JsonKind::Scalar && $this->value === null;
    }

    public function string(bool $nonblank = false): string
    {
        if (!is_string($this->value) || ($nonblank && trim($this->value) === '')) {
            throw IntegrationError::invalid('string');
        }
        return $this->value;
    }

    public function nullableString(): ?string
    {
        return $this->isNull() ? null : $this->string();
    }

    public function int(): int
    {
        if (!is_int($this->value)) {
            throw IntegrationError::invalid('integer');
        }
        return $this->value;
    }

    public function bool(): bool
    {
        if (!is_bool($this->value)) {
            throw IntegrationError::invalid('boolean');
        }
        return $this->value;
    }

    public function with(string $key, self $value): self
    {
        $members = $this->members();
        $members[$key] = $value;
        return self::object($members);
    }

    public function without(string $key): self
    {
        $members = $this->members();
        unset($members[$key]);
        return self::object($members);
    }

    /** @return stdClass|list<self>|string|int|float|bool|null */
    public function jsonSerialize(): stdClass|array|string|int|float|bool|null
    {
        if ($this->kind === JsonKind::Object) {
            $result = new stdClass();
            foreach ($this->members() as $key => $value) {
                $result->{(string) $key} = $value;
            }
            return $result;
        }
        if ($this->kind === JsonKind::List) {
            return $this->elements();
        }
        if (is_array($this->value)) {
            throw IntegrationError::invalid('scalar');
        }
        return $this->value;
    }
}
