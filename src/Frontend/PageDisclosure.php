<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Frontend;

use VeraTag\Bolt\Domain\JsonValue;
use VeraTag\Bolt\Domain\RendererRequirement;

final readonly class PageDisclosure
{
    /** @param list<RendererRequirement> $renderers */
    public function __construct(public JsonValue $payload, public array $renderers, public int $count)
    {
    }
}
