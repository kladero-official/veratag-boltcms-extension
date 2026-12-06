<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

enum SortDirection: string
{
    case Asc = 'asc';
    case Desc = 'desc';
}
