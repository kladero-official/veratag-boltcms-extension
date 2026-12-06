<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class RendererStatus
{
    public function __construct(public RendererRequirement $requirement, public ?string $cachedVersion, public bool $ok, public ?string $message, public ?string $at)
    {
    }

    public function json(): JsonValue
    {
        return JsonValue::object(['fileName' => JsonValue::scalar($this->requirement->fileName), 'requiredVersion' => JsonValue::scalar($this->requirement->version), 'cachedVersion' => JsonValue::scalar($this->cachedVersion), 'lastFetchOk' => JsonValue::scalar($this->ok), 'lastFetchErrorMessage' => JsonValue::scalar($this->message), 'lastFetchAt' => JsonValue::scalar($this->at)]);
    }
}
