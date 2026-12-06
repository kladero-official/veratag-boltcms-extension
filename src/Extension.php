<?php

declare(strict_types=1);

namespace VeraTag\Bolt;

use Bolt\Extension\BaseExtension;

final class Extension extends BaseExtension
{
    public function getName(): string
    {
        return 'vera[tag]';
    }
}
