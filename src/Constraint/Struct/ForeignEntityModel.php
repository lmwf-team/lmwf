<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

use InvalidArgumentException;
use LMWF\ErrorHandling\Enum\ExceptionCode;

final readonly class ForeignEntityModel extends AbstractModel
{
    public function __construct(
        public EntityModel $entityModel,
        public string $referenceKeyInChild,
        public string $referenceKeyInParent,
        bool $isNullable = false,
    ) {
        if ($entityModel->isNullable) {
            throw new InvalidArgumentException(
                'The entity model of a foreign entity model cannot be nullable.',
                ExceptionCode::CONSTRAINT_STRUCT_FOREIGNENTITYMODEL_ENTITY_MODEL_IS_NULLABLE->value,
            );
        }
        parent::__construct($isNullable);
    }
}
