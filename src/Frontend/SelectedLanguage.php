<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Frontend;

final readonly class SelectedLanguage
{
    /** @param array<string,string> $slots */
    public function __construct(public string $language, public array $slots)
    {
    }
}
