<?php

declare(strict_types=1);

namespace LMWF\Validation;

use LMWF\Validation\Struct\IndividualViolation;
use LMWF\Constraint\Struct\IRangeConstraint;

final readonly class RangeValidator
{
    public function __construct(
        private IRangeConstraint $constraint,
    ) {
    }

    /**
     * @return list<IndividualViolation>
     */
    public function validateInt(int $value): array
    {
        $violations = [];
        if (null !== $this->constraint->upperLimit && $value > $this->constraint->upperLimit) {
            $violations[] =  new IndividualViolation($this->constraint, "$value is higher than set maximum.");
        }
        if (null !== $this->constraint->lowerLimit && $value < $this->constraint->lowerLimit) {
            $violations[] =  new IndividualViolation($this->constraint, "$value is lower than set minimum.");
        }
        return $violations;
    }

    /**
     * @return list<IndividualViolation>
     */
    public function validateString(string $value): array
    {
        $violations = [];
        if (null !== $this->constraint->upperLimit && mb_strlen($value) > $this->constraint->upperLimit) {
            $violations[] =  new IndividualViolation($this->constraint, "$value is higher than set maximum.");
        }
        if (null !== $this->constraint->lowerLimit && mb_strlen($value) < $this->constraint->lowerLimit) {
            $violations[] =  new IndividualViolation($this->constraint, "$value is lower than set minimum.");
        }
        return $violations;
    }
}
