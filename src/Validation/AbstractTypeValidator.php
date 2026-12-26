<?php

declare(strict_types=1);

namespace LMWF\Validation;

use BadMethodCallException;
use InvalidArgumentException;
use LMWF\Constraint\Struct\INotNullConstraint;
use LMWF\Constraint\Struct\ArrayModel;
use LMWF\Validation\Struct\IndividualViolation;
use LMWF\Constraint\Struct\IModel;
use LMWF\Constraint\Struct\BoolModel;
use LMWF\Constraint\Struct\DataArrayModel;
use LMWF\Constraint\Struct\DateTimeModel;
use LMWF\Constraint\Struct\EntityListModel;
use LMWF\Constraint\Struct\EntityModel;
use LMWF\Constraint\Struct\ForeignEntityModel;
use LMWF\Constraint\Struct\IntModel;
use LMWF\Constraint\Struct\IScalarModel;
use LMWF\Constraint\Struct\ListModel;
use LMWF\Constraint\Struct\StringModel;
use LMWF\Validation\Enum\ConstraintViolationCode;
use LMWF\Validation\Struct\TypeViolation;
use LMWF\Validation\Struct\ValueViolation;

/**
 * Validator for app data.
 *
 * Validates the data is not null if the model does not allow that, that it is
 * of the correct type and that the value is allowed.
 */
abstract readonly class AbstractTypeValidator implements ITypeValidator
{
    public function __construct(
        private ?INotNullConstraint $notNullConstraint,
    ) {
    }

    #[\Override]
    public function validate(mixed $value): null|TypeViolation|ValueViolation
    {
        if (null !== $value) {
            /**
             * This is because PHPStan does not yet distinguish between the
             * mixed data type and the non-nullable mixed data type.
             * @phpstan-ignore argument.type
             */
            return $this->validateNonNullValue($value);
        }
        if (null !== $this->notNullConstraint) {
            return new TypeViolation(
                $this->notNullConstraint,
                'Data is not allowed to be null.',
            );
        }
        return null;
    }

    /**
     * @param object|array<mixed>|string|float|int|bool $value
     */
    abstract public function validateNonNullValue(array|bool|float|int|object|string $value): null|TypeViolation|ValueViolation;
}
