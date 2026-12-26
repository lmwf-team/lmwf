<?php

declare(strict_types=1);

namespace LMWF\Http\Struct;

use LMWF\Http\Enum\RoutingParamIssueCode;

final readonly class RoutingParamIssue
{
    public function __construct(
        public RoutingParamIssueCode $code,
        public RouteDef $routeDef,
        public int $actualNArgs,
    ) {
    }
}
