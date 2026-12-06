<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class PlacementSchema
{
    public function __construct(public string $name, public string $version)
    {
    }
}
