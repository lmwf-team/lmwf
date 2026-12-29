<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

use InvalidArgumentException;
use LMWF\ErrorHandling\Enum\ExceptionCode;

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
            throw new InvalidArgumentException(
                'The foreign entity model of an entity list model cannot be nullable.',
                ExceptionCode::CONSTRAINT_STRUCT_ENTITYLISTMODEL_ITEM_MODEL_IS_NULLABLE->value,
            );
        }
        parent::__construct($isNullable);
    }
}
