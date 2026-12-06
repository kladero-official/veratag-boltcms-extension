<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class TextTemplate
{
    /**
     * @param list<Issue> $issues
     * @param array<string, string> $texts
     */
    public function __construct(public string $name, public array $issues, public array $texts, public JsonValue $json)
    {
    }
}
