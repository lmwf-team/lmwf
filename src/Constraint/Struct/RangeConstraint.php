<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

use InvalidArgumentException;
use LMWF\ErrorHandling\Enum\ExceptionCode;

final readonly class RangeConstraint implements IRangeConstraint
{
    public function __construct(
        #[\Override]
        public ?int $lowerLimit = 0,
        #[\Override]
        public ?int $upperLimit = null,
    ) {
        if (null !== $lowerLimit && null !== $upperLimit && $lowerLimit > $upperLimit) {
            throw new InvalidArgumentException(
                'Min cannot be higher than max.',
                ExceptionCode::CONSTRAINT_STRUCT_RANGECONSTRAINT_MIN_IS_HIGHER_THAN_MAX->value,
            );
        } elseif (null === $lowerLimit && null === $upperLimit) {
            throw new InvalidArgumentException(
                'Both the lower and upper limits cannot be null.',
                ExceptionCode::CONSTRAINT_STRUCT_RANGECONSTRAINT_NO_LIMIT->value,
            );
        }
    }
}
