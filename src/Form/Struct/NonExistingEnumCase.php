<?php

declare(strict_types=1);

namespace LMWF\Form\Struct;

/**
 * A submitted value that is not one of the cases of an enum. It is refused by
 * the validator of StringEnumModel.
 */
final readonly class NonExistingEnumCase
{
    public function __construct(
        public string $value,
    ) {
    }
}
