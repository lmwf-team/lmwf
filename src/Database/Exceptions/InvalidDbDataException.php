<?php

declare(strict_types=1);

namespace LMWF\Database\Exceptions;

use InvalidArgumentException;
use LMWF\Constraint\Struct\IModel;

class InvalidDbDataException extends InvalidArgumentException
{
    public function __construct(mixed $dbData, IModel $model, int $code, ?string $propertyName = null)
    {
        $modelClass = get_class($model);
        parent::__construct(
            "DB data is not of any type supported by the '{$modelClass}' with key '{$propertyName}'\n" .
            var_export($dbData, true),
            $code,
        );
    }
}
