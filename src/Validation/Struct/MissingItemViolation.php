<?php

declare(strict_types=1);

namespace LMWF\Validation\Struct;

use LMWF\Constraint\Struct\IModel;
use LMWF\Validation\Enum\ConstraintViolationCode;

final readonly class MissingItemViolation implements ValueViolation
{
    public function __construct(
        public IModel $itemModel,
    ) {
    }

    public function getCode(): ConstraintViolationCode
    {
        return ConstraintViolationCode::ARRAY_ITEM;
    }

    public function getConstraint(): IModel
    {
        return $this->itemModel;
    }
}
