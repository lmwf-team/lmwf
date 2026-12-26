<?php

declare(strict_types=1);

namespace LMWF\Http\Enum;

/**
 * Access to a route when it is not restricted to a list of roles.
 */
enum Access
{
    /**
     * Anyone can access the route, whatever their roles.
     */
    case Public;
}
