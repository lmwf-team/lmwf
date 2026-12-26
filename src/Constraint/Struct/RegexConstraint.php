<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

final readonly class RegexConstraint implements IRegexConstraint
{
    public function __construct(
        #[\Override]
        public string $regex,
    ) {
    }
}
