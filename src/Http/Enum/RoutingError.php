<?php

declare(strict_types=1);

namespace LMWF\Http\Enum;

enum RoutingError
{
    case RouteNotFound;
    case UnsupportedArgs;
}
