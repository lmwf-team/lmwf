<?php

declare(strict_types=1);

namespace LMWF\Database\Struct;

use LMWF\Database\Enum\DbCodeErr;
use PDOException;

final readonly class DbErr
{
    public function __construct(
        public DbCodeErr $code,
        public PDOException $throwable,
    ) {
    }
}
