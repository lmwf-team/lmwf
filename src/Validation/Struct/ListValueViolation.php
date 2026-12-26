<?php

declare(strict_types=1);

namespace LMWF\Validation\Struct;

use LMWF\Constraint\Struct\ArrayModel;
use LMWF\Constraint\Struct\EntityListModel;
use LMWF\Constraint\Struct\ListModel;
use LMWF\Validation\Enum\ConstraintViolationCode;

final readonly class ListValueViolation implements ValueViolation
{
    /**
     * @param array<int, TypeViolation|ValueViolation> $itemViolations
     */
    public function __construct(
        public ListModel|EntityListModel $model,
        public array $itemViolations,
    ) {
    }

    public function getCode(): ConstraintViolationCode
    {
        return ConstraintViolationCode::ARRAY_ITEM;
    }

    public function getConstraint(): ListModel|EntityListModel
    {
        return $this->model;
    }
}
