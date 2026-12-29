<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

use InvalidArgumentException;
use LMWF\ErrorHandling\Enum\ExceptionCode;

/**
 * @todo For now, it only works with string-backed enums.
 */
final readonly class EnumConstraint implements IEnumConstraint
{
    /**
     * @var list<string>
     */
    #[\Override]
    public array $values;

    /**
     * @param list<\BackedEnum> $enumCases List of permitted values.
     */
    public function __construct(
        public array $enumCases,
    ) {
        $values = [];
        foreach ($enumCases as $c) {
            if (!is_string($c->value)) {
                throw new InvalidArgumentException(
                    'Enum must be string-backed.',
                    ExceptionCode::CONSTRAINT_STRUCT_ENUMCONSTRAINT_ENUM_IS_NOT_STRING_BACKED->value,
                );
            }
            $values[] = $c->value;
        }
        $this->values = $values;
    }
}
