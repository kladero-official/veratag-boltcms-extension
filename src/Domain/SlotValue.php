<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

final readonly class SlotValue
{
    public function __construct(public ?string $custom, public ?string $templateRef)
    {
        if (($custom === null) === ($templateRef === null)) {
            throw IntegrationError::invalid('slot');
        }
    }
}
