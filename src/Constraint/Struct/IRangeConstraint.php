<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

use LMWF\Constraint\IConstraint;

interface IRangeConstraint extends IConstraint
{
    public ?int $lowerLimit { get; }
    public ?int $upperLimit { get; }
}
