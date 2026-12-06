<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class Configuration
{
    /**
     * @param list<Issue> $issues
     * @param list<string> $placementRefs
     * @param array<string, array<string, SlotValue>> $slots
     */
    public function __construct(public string $name, public array $issues, public array $placementRefs, public array $slots, public JsonValue $json)
    {
    }
}
