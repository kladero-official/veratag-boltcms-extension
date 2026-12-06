<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class ContentItem
{
    /** @param list<Issue> $issues */
    public function __construct(public string $contentId, public string $contentType, public string $htmlTag, public JsonValue $display, public ?string $disclosureType, public ?string $configurationRef, public ?bool $disclosed, public array $issues, public JsonValue $json)
    {
    }
}
