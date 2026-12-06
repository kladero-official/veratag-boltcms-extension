<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class Page
{
    /** @param list<ContentItem> $content */
    public function __construct(public string $url, public array $content, public JsonValue $json)
    {
    }
}
