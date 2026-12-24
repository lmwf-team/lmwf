<?php

declare(strict_types=1);

namespace LMWF\Http\DataStructures;

/**
 * Makes explicit that a route definition takes the value of a setting from its
 * parent.
 */
enum Inherit
{
    case FromParent;
}
