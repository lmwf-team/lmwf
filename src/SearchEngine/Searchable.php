<?php

declare(strict_types=1);

namespace LMWF\SearchEngine;

use InvalidArgumentException;
use LMWF\ErrorHandling\Enum\ExceptionCode;

final readonly class Searchable
{
    public function __construct(
        public string $name,
        public float $importance,
    ) {
        if ($importance < 0 || $importance > 1) {
            throw new InvalidArgumentException(
                'The importance must be between 0 and 1.',
                ExceptionCode::SEARCHENGINE_SEARCHABLE_IMPORTANCE_OUT_OF_RANGE->value,
            );
        }
    }
}
