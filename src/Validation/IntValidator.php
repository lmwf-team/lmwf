<?php

declare(strict_types=1);

namespace LMWF\Validation;

use LMWF\Validation\Struct\IndividualViolation;
use LMWF\Constraint\Struct\IntModel;
use LMWF\Validation\Struct\ScalarValueViolation;
use LMWF\Validation\Struct\TypeViolation;
use LMWF\Validation\Struct\ValueViolation;

final readonly class IntValidator extends AbstractTypeValidator
{
    public function __construct(
        private IntModel $model,
    ) {
        parent::__construct($model->notNullConstraint);
    }

    #[\Override]
    public function validateNonNullValue(array|bool|float|int|object|string $value): null|TypeViolation|ValueViolation
    {
        if (!is_int($value)) {
            return new TypeViolation($this->model);
        }

        $rangeConstraint = $this->model->rangeConstraint;
        $violations = [];
        if (null !== $rangeConstraint) {
            if (null !== $rangeConstraint->lowerLimit && $value < $rangeConstraint->lowerLimit) {
                $violations[] = new IndividualViolation($rangeConstraint, 'Value must be higher than ' . $rangeConstraint->lowerLimit . '.');
            }

            if (null !== $rangeConstraint->upperLimit && $value > $rangeConstraint->upperLimit) {
                $violations[] = new IndividualViolation($rangeConstraint, 'Value must be lower than ' . $rangeConstraint->upperLimit . '.');
            }
        }
        return [] === $violations ? null : new ScalarValueViolation($violations);
    }
}
