<?php

declare(strict_types=1);

namespace LMWF\Http\Struct;

final readonly class RouteNotFoundIssue
{
    public function __construct(
        public string $nextSeg,
    ) {
    }
}
