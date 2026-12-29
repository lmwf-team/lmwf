<?php

declare(strict_types=1);

namespace LMWF\DataStructures;

use InvalidArgumentException;
use LMWF\ErrorHandling\Enum\ExceptionCode;

/**
 * Immutable list of heterogeneous data, guaranteed to have zero-indexed
 * sequential property keys.
 *
 * @template TValue = mixed
 * @extends ImmutableArray<int, TValue, list<TValue>>
 */
final readonly class AppList extends ImmutableArray
{
    /**
     * @param list<TValue> $data
     */
    public function __construct(array $data = [])
    {
        if (!array_is_list($data)) {
            throw new InvalidArgumentException(
                'Constructor must receive a list.',
                ExceptionCode::DATASTRUCTURES_APPLIST_NOT_A_LIST->value,
            );
        }

        parent::__construct($data);
    }

    /**
     * @param TValue $value
     * @return self<TValue>
     */
    public function append(mixed $value): self
    {
        $newData = $this->data;
        $newData[] = $value;
        return new self($newData);
    }

    /**
     * @template TReturn of mixed
     * @param callable(TValue): TReturn $callback
     * @return self<TReturn>
     */
    public function map(callable $callback): self
    {
        return new self(array_map($callback, $this->data));
    }

    /**
     * @param callable(TValue): bool $callback
     * @return self<TValue>
     */
    public function filter(callable $callback): self
    {
        return new self(array_values(array_filter($this->data, $callback)));
    }
}
