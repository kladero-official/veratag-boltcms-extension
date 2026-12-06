<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

enum LanguageMode: string
{
    case Visitor = 'visitor_preferred';
    case Site = 'server_preferred';
}
