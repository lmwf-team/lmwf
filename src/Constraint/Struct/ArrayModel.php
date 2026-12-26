<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

use Closure;

/**
 * Model for data consisting of properties identified with a string key.
 *
 * The model specifies the keys, and the model for each of its properties.
 */
abstract readonly class ArrayModel extends AbstractModel
{
    /**
     * Each property has a unique key in the context of the model.
     *
     * @var array<string, IModel>
     */
    public array $properties;

    /**
     * @param array<string, IModel>|(Closure(static): array<string, IModel>) $properties
     * An associative list of properties, or a function returning it, which
     * receives the model being created. The latter is for models that refer to
     * themselves.
     * @param bool $isNullable Whether this model is nullable.
     * @todo Check that property keys are strings.
     */
    public function __construct(
        array|Closure $properties,
        bool $isNullable = false,
    ) {
        parent::__construct($isNullable);
        $this->properties = is_array($properties) ? $properties : $properties($this);
    }

    /**
     * @param non-decimal-int-string $key
     */
    abstract public function addProperty(string $key, IModel $model): self;

    /**
     * @param list<string> $propertiesToKeep
     * @todo Rename to keep, pick, or select.
     */
    abstract public function prune(array $propertiesToKeep): self;

    /**
     * @param non-decimal-int-string $keyToRemove
     */
    abstract public function removeProperty(string $keyToRemove): self;
}
