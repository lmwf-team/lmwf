<?php

declare(strict_types=1);

namespace LMWF\Form\Struct;

/**
 * A submitted value that is not an integer, or that is too big to be one. It is
 * refused by the validator of IntModel.
 */
final readonly class InvalidInt
{
    public function __construct(
        public string $value,
    ) {
    }
}
