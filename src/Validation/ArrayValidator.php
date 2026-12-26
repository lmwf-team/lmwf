<?php

declare(strict_types=1);

namespace LMWF\Validation;

use LMWF\Constraint\Struct\ArrayModel;
use LMWF\Validation\Struct\DictValueViolation;
use LMWF\Validation\Struct\MissingItemViolation;
use LMWF\Validation\Struct\TypeViolation;
use LMWF\Validation\Struct\ValueViolation;

final readonly class ArrayValidator implements ITypeValidator
{
    public function __construct(
        private ArrayModel $model,
    ) {
    }

    /**
     * Validates that the given value is not null if the model does not allow
     * null values, that it is an an array and that it only defines the keys
     * associated with a property and all of the keys, and that the values
     * associated with the key fit the corresponding property's model.
     *
     * @return ($value is array ? null|DictValueViolation : TypeViolation)
     */
    #[\Override]
    public function validate(mixed $value): null|TypeViolation|DictValueViolation
    {
        if (!is_array($value)) {
            if (null === $value && null !== $this->model->notNullConstraint) {
                return new TypeViolation($this->model->notNullConstraint, 'Data is not allowed to be null.');
            }
            return new TypeViolation($this->model);
        }

        $validatorFactory = new ValidatorFactory();
        $violations = [];
        foreach ($this->model->properties as $key => $model) {
            $validationResult = key_exists($key, $value) ?
                $validatorFactory->create($model)->validate($value[$key]) :
                new MissingItemViolation($model);
            if ($validationResult instanceof TypeViolation or $validationResult instanceof ValueViolation) {
                $violations[$key] = $validationResult;
            }
        }

        if ([] === $violations) {
            return null;
        }
        return new DictValueViolation($this->model, $violations);
    }
}
