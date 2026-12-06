<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

enum ContentSort: string
{
    case Added = 'ADDED_ORDER';
    case Type = 'CONTENT_TYPE';
    case Disclosure = 'DISCLOSURE_TYPE';
    case Url = 'PAGE_URL';
}
