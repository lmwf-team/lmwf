<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

use LMWF\Constraint\IConstraint;

interface IRegexConstraint extends IConstraint
{
    public string $regex { get; }
}
