<?php

declare(strict_types=1);

namespace LMWF\Validation;

use LMWF\Constraint\Struct\IEnumConstraint;
use LMWF\Constraint\Struct\IRegexConstraint;
use LMWF\Validation\Struct\IndividualViolation;
use LMWF\Constraint\Struct\StringModel;
use LMWF\Validation\Struct\ScalarValueViolation;
use LMWF\Validation\Struct\TypeViolation;

final readonly class StringValidator extends AbstractTypeValidator
{
    public function __construct(
        private StringModel $model,
    ) {
        parent::__construct($model->notNullConstraint);
    }

    #[\Override]
    public function validateNonNullValue(array|bool|float|int|object|string $value): null|TypeViolation|ScalarValueViolation
    {
        if (!is_string($value)) {
            return new TypeViolation($this->model);
        }
        $violations = [];

        if (null !== $this->model->rangeConstraint) {
            $violations = [...$violations, ...new RangeValidator($this->model->rangeConstraint)->validateString($value)];
        }

        if (null !== $this->model->regexConstraint) {
            $violations = [...$violations, ...$this->isRegexValid($value, $this->model->regexConstraint)];
        }

        if (null !== $this->model->enumConstraint) {
            $violations = [...$violations, ...$this->validateEnum($value, $this->model->enumConstraint)];
        }

        if ([] === $violations) {
            return null;
        }
        return new ScalarValueViolation($violations);
    }

    /**
     * @return list<IndividualViolation>
     */
    private function validateEnum(string $value, IEnumConstraint $constraint): array
    {
        if (!in_array($value, $constraint->values, true)) {
            return [
                new IndividualViolation($constraint),
            ];
        }
        return [];
    }

    /**
     * @return list<IndividualViolation>
     */
    public function isRegexValid(string $value, IRegexConstraint $constraint): array
    {
        if (1 !== preg_match('/' . $constraint->regex . '/', $value)) {
            return [
                new IndividualViolation($constraint),
            ];
        }
        return [];
    }
}
