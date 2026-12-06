<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class ChannelDetails
{
    public function __construct(public ?string $displayName, public ChannelPaths $paths, public LanguageSettings $language, public JsonValue $push, public JsonValue $json)
    {
    }
}
