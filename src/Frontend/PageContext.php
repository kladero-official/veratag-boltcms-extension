<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Frontend;

final readonly class PageContext
{
    /** @param list<string> $visitorLanguages */
    public function __construct(public string $site, public string $url, public string $path, public string $siteLocale, public array $visitorLanguages)
    {
    }
}
