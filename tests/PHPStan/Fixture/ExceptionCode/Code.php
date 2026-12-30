<?php

declare(strict_types=1);

namespace LMWF\Tests\PHPStan\Fixture\ExceptionCode;

enum Code: int
{
    case NeverUsed = 1;
    case UsedOnce = 2;
    case UsedTwice = 3;
}
