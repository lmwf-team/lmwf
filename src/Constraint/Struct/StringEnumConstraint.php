<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

final readonly class StringEnumConstraint implements IEnumConstraint
{
    /**
     * @param list<string> $values List of permitted values.
     */
    public function __construct(
        #[\Override]
        public array $values,
    ) {
    }
}
