<?php

declare(strict_types=1);

namespace LMWF\Form\Struct;

final readonly class NonExistingEnumCase
{
    public function __construct(
        public string $value,
    ) {
    }
}
