<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

use InvalidArgumentException;

final readonly class RangeConstraint implements IRangeConstraint
{
    public function __construct(
        #[\Override]
        public ?int $lowerLimit = 0,
        #[\Override]
        public ?int $upperLimit = null,
    ) {
        if (null !== $lowerLimit && null !== $upperLimit && $lowerLimit > $upperLimit) {
            throw new InvalidArgumentException('Min cannot be higher than max.');
        } elseif (null === $lowerLimit && null === $upperLimit) {
            throw new InvalidArgumentException('Both the lower and upper limits cannot be null.');
        }
    }
}
