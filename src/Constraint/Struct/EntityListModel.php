<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

use InvalidArgumentException;

/**
 * @todo Create IListModel interface for lists, with certain constraints like
 * size.
 */
final readonly class EntityListModel extends AbstractModel
{
    public function __construct(
        public ForeignEntityModel $itemModel,
        bool $isNullable = false,
    ) {
        if ($itemModel->isNullable) {
            throw new InvalidArgumentException('The foreign entity model of an entity list model cannot be nullable.');
        }
        parent::__construct($isNullable);
    }
}
