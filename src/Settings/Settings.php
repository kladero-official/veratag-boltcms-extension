<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Settings;

use VeraTag\Bolt\Domain\JsonValue;

final readonly class Settings
{
    public function __construct(public JsonValue $value)
    {
        foreach (['key', 'pushSecret', 'verificationToken'] as $name) {
            $value->get($name)->string();
        }
        foreach (['connected', 'pushEnabled'] as $name) {
            $value->get($name)->bool();
        }
        foreach (['due', 'heartbeat', 'rendererDue', 'lastReceived'] as $name) {
            $value->get($name)->nullableString();
        }
        $attempt = $value->get('attempt');
        $attempt->get('httpResponseCode')->int();
        $attempt->get('httpStatusText')->string();
        $attempt->get('message')->string();
        $attempt->get('ok')->bool();
        $count = $attempt->get('receivedDisclosureEntryCount');
        if (!$count->isNull()) {
            $count->int();
        }
        $attempt->get('statusSource')->string(true);
        $attempt->get('updated_at')->string();
    }

    public static function initial(): self
    {
        return new self(JsonValue::object([
            'key' => JsonValue::scalar(''), 'pushSecret' => JsonValue::scalar(''), 'verificationToken' => JsonValue::scalar(''),
            'connected' => JsonValue::scalar(false), 'pushEnabled' => JsonValue::scalar(false),
            'due' => JsonValue::scalar(null), 'heartbeat' => JsonValue::scalar(null), 'rendererDue' => JsonValue::scalar(null), 'lastReceived' => JsonValue::scalar(null),
            'attempt' => JsonValue::object(['httpResponseCode' => JsonValue::scalar(0), 'httpStatusText' => JsonValue::scalar(''), 'message' => JsonValue::scalar(''), 'ok' => JsonValue::scalar(false), 'receivedDisclosureEntryCount' => JsonValue::scalar(null), 'statusSource' => JsonValue::scalar('local-plugin'), 'updated_at' => JsonValue::scalar('')]),
        ]));
    }

    public function with(string $field, JsonValue $value): self
    {
        return new self($this->value->with($field, $value));
    }

    public function key(SecretCipher $cipher): string
    {
        $encrypted = $this->value->get('key')->string();
        return $encrypted === '' ? '' : $cipher->decrypt($encrypted);
    }

    public function pushSecret(SecretCipher $cipher): string
    {
        $encrypted = $this->value->get('pushSecret')->string();
        return $encrypted === '' ? '' : $cipher->decrypt($encrypted);
    }
}
