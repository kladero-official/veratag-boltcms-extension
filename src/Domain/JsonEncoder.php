<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class JsonEncoder
{
    public function encode(JsonValue $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR);
    }

    public function encodeScript(JsonValue $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }
}
