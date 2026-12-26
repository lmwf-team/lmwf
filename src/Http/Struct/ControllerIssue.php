<?php

declare(strict_types=1);

namespace LMWF\Http\Struct;

use LMWF\Http\Enum\ControllerIssueCode;

final readonly class ControllerIssue
{
    public function __construct(
        public ControllerIssueCode $code,
    ) {
    }
}
