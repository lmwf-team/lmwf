<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

use Closure;
use InvalidArgumentException;
use LMWF\ErrorHandling\Enum\ExceptionCode;

/**
 * An ArrayModel where there must be a property identifying the entity amongst
 * others entities of the same model, as well as the model among other models.
 *
 * @todo Disallow sub EntityModel sub properties that are not contained within
 * a ForeignEntityModel?
 * @todo Check all property keys are snake_case.
 */
final readonly class EntityModel extends ArrayModel
{
    /**
     * @param string $identifier A snake_case identifier for the model.
     * @param array<string, IModel>|(Closure(self): array<string, IModel>) $properties
     * An associative list of properties, or a function returning it, which
     * receives the model being created. The latter is for models that refer to
     * themselves.
     * @param non-decimal-int-string $idKey The key of the property identifying entities of the
     * same model.
     * @param bool $isNullable Whether the entity is nullable.
     * @todo Check that property keys are strings.
     */
    public function __construct(
        public string $identifier,
        array|Closure $properties,
        public string $idKey = 'id',
        bool $isNullable = false,
    ) {
        parent::__construct($properties, $isNullable);
        if (!key_exists($idKey, $this->properties)) {
            throw new InvalidArgumentException(
                'Specified ID key is not among the model’s properties.',
                ExceptionCode::CONSTRAINT_STRUCT_ENTITYMODEL_ID_KEY_IS_NOT_A_PROPERTY->value,
            );
        }
    }

    /**
     * @param non-decimal-int-string $key
     */
    public function addItselfAsProperty(
        string $key,
        string $referenceKeyInChild,
        string $referenceKeyInParent,
        bool $isNullable,
    ): self {
        return new self(
            $this->identifier,
            fn (self $model) => [
                ...$this->properties,
                $key => new ForeignEntityModel($model, $referenceKeyInChild, $referenceKeyInParent, $isNullable),
            ],
            $this->idKey,
            $this->isNullable,
        );
    }

    #[\Override]
    public function addProperty(string $key, IModel $model): self
    {
        if (key_exists($key, $this->properties)) {
            throw new InvalidArgumentException(
                'A property already exists with that key.',
                ExceptionCode::CONSTRAINT_STRUCT_ENTITYMODEL_PROPERTY_ALREADY_EXISTS->value,
            );
        }
        return new self(
            $this->identifier,
            [$key => $model] + $this->properties,
            $this->idKey,
            $this->isNullable,
        );
    }

    #[\Override]
    public function prune(array $propertiesToKeep): self
    {
        return new self(
            $this->identifier,
            array_filter($this->properties, fn ($key) => in_array($key, $propertiesToKeep, strict: true), ARRAY_FILTER_USE_KEY),
            $this->idKey,
            $this->isNullable,
        );
    }

    #[\Override]
    public function removeProperty(string $keyToRemove): self
    {
        if (key_exists($keyToRemove, $this->properties)) {
            return new self(
                $this->identifier,
                array_filter($this->properties, fn ($key) => $key !== $keyToRemove, ARRAY_FILTER_USE_KEY),
                $this->idKey,
                $this->isNullable,
            );
        }
        throw new InvalidArgumentException(
            'No property with that key exists.',
            ExceptionCode::CONSTRAINT_STRUCT_ENTITYMODEL_PROPERTY_DOES_NOT_EXIST->value,
        );
    }

    public function setIdentifier(string $newIdentifier): self
    {
        return new self(
            $newIdentifier,
            $this->properties,
            $this->idKey,
            $this->isNullable
        );
    }
}
