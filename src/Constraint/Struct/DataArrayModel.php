<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

use InvalidArgumentException;
use LMWF\ErrorHandling\Enum\ExceptionCode;

/**
 * Default implementation of the ArrayModel abstract class.
 */
final readonly class DataArrayModel extends ArrayModel
{
    #[\Override]
    public function addProperty(string $key, IModel $model): self
    {
        if (key_exists($key, $this->properties)) {
            throw new InvalidArgumentException(
                'A property already exists with that key.',
                ExceptionCode::CONSTRAINT_STRUCT_DATAARRAYMODEL_PROPERTY_ALREADY_EXISTS->value,
            );
        }
        return new self(
            [$key => $model] + $this->properties,
            $this->isNullable,
        );
    }

    /**
     * @todo Use clone?
     */
    #[\Override]
    public function prune(array $propertiesToKeep): self
    {
        return new self(
            array_filter($this->properties, fn ($key) => in_array($key, $propertiesToKeep, strict: true), ARRAY_FILTER_USE_KEY),
            $this->isNullable,
        );
    }

    #[\Override]
    public function removeProperty(string $keyToRemove): self
    {
        if (key_exists($keyToRemove, $this->properties)) {
            return new self(
                array_filter($this->properties, fn ($key) => $key !== $keyToRemove, ARRAY_FILTER_USE_KEY),
                $this->isNullable,
            );
        }
        throw new InvalidArgumentException(
            'No property with that key exists.',
            ExceptionCode::CONSTRAINT_STRUCT_DATAARRAYMODEL_PROPERTY_DOES_NOT_EXIST->value,
        );
    }
}
