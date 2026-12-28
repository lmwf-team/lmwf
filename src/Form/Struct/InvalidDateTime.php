<?php

declare(strict_types=1);

namespace LMWF\Form\Struct;

/**
 * A submitted value that is not a valid date. It is refused by the validator of
 * DateTimeModel.
 */
final readonly class InvalidDateTime
{
    public function __construct(
        public string $value,
    ) {
    }
}
