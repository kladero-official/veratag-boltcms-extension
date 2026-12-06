<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Sync;

use VeraTag\Bolt\Domain\JsonValue;

final readonly class PullResult
{
    public function __construct(public ?int $batchId, public bool $ok, public string $message, public JsonValue $status)
    {
    }

    public function json(): JsonValue
    {
        return $this->status->with('batchId', JsonValue::scalar($this->batchId))->with('ok', JsonValue::scalar($this->ok))->with('message', JsonValue::scalar($this->message));
    }
}
