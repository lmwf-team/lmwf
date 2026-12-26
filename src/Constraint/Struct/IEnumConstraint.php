<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

use LMWF\Constraint\IConstraint;

interface IEnumConstraint extends IConstraint
{
    /**
     * @var list<string> List of permitted string values.
     */
    public array $values { get; }
}
