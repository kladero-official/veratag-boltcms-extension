<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class PushResult
{
    public function __construct(public bool $ok, public string $instruction, public ?string $ref, public ?string $message = null, public int $httpStatus = 200)
    {
    }

    public function json(): JsonValue
    {
        $value = JsonValue::object(['ok' => JsonValue::scalar($this->ok), 'instruction' => JsonValue::scalar($this->instruction), 'ref' => JsonValue::scalar($this->ref)]);
        return $this->message === null ? $value : $value->with('message', JsonValue::scalar($this->message));
    }
}
