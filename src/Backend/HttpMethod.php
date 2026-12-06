<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Backend;

enum HttpMethod: string
{
    case Get = 'GET';
    case Put = 'PUT';
    case Patch = 'PATCH';
    case Delete = 'DELETE';
}
