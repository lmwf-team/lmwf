<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

use BackedEnum;
use InvalidArgumentException;
use LMWF\ErrorHandling\Enum\ExceptionCode;
use Override;

final readonly class StringEnumModel extends AbstractModel implements IScalarModel
{
    /**
     * @param list<BackedEnum> $cases Set of allowed string-backed enum
     * cases.
     * @todo ci_cd Tell Phpstan for support for generic in backed enums (e.g.
     * BackedEnum<string>).
     */
    public function __construct(
        public array $cases,
        bool $isNullable = false,
    ) {
        foreach ($cases as $case) {
            if (!$case instanceof BackedEnum || !is_string($case->value)) {
                throw new InvalidArgumentException(code: ExceptionCode::CONSTRAINT_STRUCT_STRINGENUMMODEL_BAD_CASE->value);
            }
        }
        parent::__construct($isNullable);
    }
}
