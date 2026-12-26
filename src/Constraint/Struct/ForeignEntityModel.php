<?php

declare(strict_types=1);

namespace LMWF\Constraint\Struct;

use InvalidArgumentException;

final readonly class ForeignEntityModel extends AbstractModel
{
    public function __construct(
        public EntityModel $entityModel,
        public string $referenceKeyInChild,
        public string $referenceKeyInParent,
        bool $isNullable = false,
    ) {
        if ($entityModel->isNullable) {
            throw new InvalidArgumentException('The entity model of a foreign entity model cannot be nullable.');
        }
        parent::__construct($isNullable);
    }
}
