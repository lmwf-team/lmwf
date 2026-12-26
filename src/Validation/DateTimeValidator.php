<?php

declare(strict_types=1);

namespace LMWF\Validation;

use DateTimeInterface;
use LMWF\Constraint\Struct\DateTimeModel;
use LMWF\Validation\Struct\TypeViolation;

final readonly class DateTimeValidator extends AbstractTypeValidator
{
    public function __construct(
        private DateTimeModel $model,
    ) {
        parent::__construct($model->notNullConstraint);
    }

    #[\Override]
    public function validateNonNullValue(array|bool|float|int|object|string $value): null|TypeViolation
    {
        if (!($value instanceof DateTimeInterface)) {
            return new TypeViolation($this->model);
        }
        return null;
    }
}
