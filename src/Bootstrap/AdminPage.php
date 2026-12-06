<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Bootstrap;

enum AdminPage: string
{
    case General = 'general';
    case Content = 'disclosures';
    case Synchronization = 'synchronization';
    case Settings = 'settings';
}
