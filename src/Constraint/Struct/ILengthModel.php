<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

/**
 * Interface for models for which an IRangeConstraint makes sense.
 */
interface ILengthModel extends IModel
{
    public ?IRangeConstraint $rangeConstraint { get; }
}
