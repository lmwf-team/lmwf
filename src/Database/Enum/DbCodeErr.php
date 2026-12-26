<?php

declare(strict_types=1);

namespace LMWF\Database\Enum;

/**
 * The reasons why the database can refuse the data of a user.
 */
enum DbCodeErr
{
    /** The row cannot be updated or deleted, because other rows refer to it. */
    case CannotUpdateOrDeleteParentRow;
    case DuplicateKey;
    case OtherConstraintFailure;
}
