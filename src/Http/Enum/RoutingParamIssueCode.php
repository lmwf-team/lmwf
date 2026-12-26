<?php

declare(strict_types=1);

namespace LMWF\Http\Enum;

enum RoutingParamIssueCode
{
    case TooManyParams;
    case NotEnoughParams;
}
