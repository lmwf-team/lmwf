<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

abstract readonly class AbstractModel implements IModel
{
    #[\Override]
    public ?INotNullConstraint $notNullConstraint;

    public function __construct(
        #[\Override]
        public bool $isNullable = false,
    ) {
        $this->notNullConstraint = $isNullable ? null : new NotNullConstraint();
    }
}
