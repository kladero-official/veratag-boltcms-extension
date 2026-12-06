<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class LanguageSettings
{
    public function __construct(public ?LanguageMode $mode, public ?SupportedLanguage $fallback)
    {
        if (($mode === null) !== ($fallback === null)) {
            throw IntegrationError::invalid('language settings');
        }
    }

    public function json(): JsonValue
    {
        return JsonValue::object([
            'preferredMode' => JsonValue::scalar($this->mode->value ?? ''),
            'fallbackLanguageBcp47' => JsonValue::scalar($this->fallback->value ?? ''),
            'hasBeenSynced' => JsonValue::scalar($this->mode !== null),
        ]);
    }
}
