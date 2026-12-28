<?php

declare(strict_types=1);

namespace LMWF\Validation;

use LMWF\Constraint\Struct\ForeignEntityModel;
use LMWF\Validation\Struct\TypeViolation;
use LMWF\Validation\Struct\ValueViolation;

/**
 * A foreign entity can be nullable, while the model of the entity itself
 * cannot.
 */
final readonly class ForeignEntityValidator extends AbstractTypeValidator
{
    public function __construct(
        private ForeignEntityModel $model,
    ) {
        parent::__construct($model->notNullConstraint);
    }

    /**
     * @todo Find a way to check that the parent ID matches the child ID.
     */
    #[\Override]
    public function validateNonNullValue(array|bool|float|int|object|string $value): null|TypeViolation|ValueViolation
    {
        return new ArrayValidator($this->model->entityModel)->validate($value);
    }
}
