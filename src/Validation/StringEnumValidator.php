<?php

declare(strict_types=1);

namespace LMWF\Validation;

use LMWF\Constraint\Struct\StringEnumModel;
use LMWF\Constraint\Struct\IEnumConstraint;
use LMWF\Constraint\Struct\IRegexConstraint;
use LMWF\Validation\Struct\IndividualViolation;
use LMWF\Constraint\Struct\StringModel;
use LMWF\Validation\Struct\ScalarValueViolation;
use LMWF\Validation\Struct\TypeViolation;

final readonly class StringEnumValidator extends AbstractTypeValidator
{
    public function __construct(
        private StringEnumModel $model,
    ) {
        parent::__construct($model->notNullConstraint);
    }

    #[\Override]
    public function validateNonNullValue(array|bool|float|int|object|string $value): null|TypeViolation
    {
        foreach ($this->model->cases as $case) {
            if ($case === $value) {
                return null;
            }
        }

        return new TypeViolation($this->model, 'Value must be exactly one of the provided enum cases.');
    }
}
