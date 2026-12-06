<?php

declare(strict_types=1);

namespace VeraTag\Bolt\Domain;

enum JsonKind
{
    case Object;
    case List;
    case Scalar;
}
