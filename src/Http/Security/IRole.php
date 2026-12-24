<?php

declare(strict_types=1);

namespace LMWF\Http\Security;

use UnitEnum;

/**
 * A role a user can have. To be implemented by an enum defined by the app, so
 * that using a role that does not exist is detected by static analysis.
 */
interface IRole extends UnitEnum
{
}
