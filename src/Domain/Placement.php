<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class Placement
{
    /**
     * @param list<Issue> $issues
     * @param array<string, string> $bindings
     */
    public function __construct(public string $name, public array $issues, public PlacementSchema $schema, public RendererRequirement $renderer, public JsonValue $params, public array $bindings, public JsonValue $json)
    {
    }
}
