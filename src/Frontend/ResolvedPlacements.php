<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Frontend;

use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Domain\RendererRequirement;

final readonly class ResolvedPlacements
{
    /**
     * @param list<JsonValue> $placements
     * @param list<RendererRequirement> $renderers
     */
    public function __construct(public array $placements, public array $renderers)
    {
    }
}
