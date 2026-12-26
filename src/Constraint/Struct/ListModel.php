<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

/**
 * @todo Rename to ScalarListModel? Merge with EntityListModel?
*/
final readonly class ListModel extends AbstractModel
{
    public function __construct(
        public IScalarModel $itemModel,
        public ?IRangeConstraint $rangeConstraint = null,
        bool $isNullable = false,
    ) {
        parent::__construct($isNullable);
    }
}
