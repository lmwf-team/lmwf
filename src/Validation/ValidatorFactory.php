<?php

declare(strict_types=1);

namespace LMWF\Validation;

use DomainException;
use LMWF\Constraint\Struct\BoolModel;
use LMWF\Constraint\Struct\DataArrayModel;
use LMWF\Constraint\Struct\DateTimeModel;
use LMWF\Constraint\Struct\EntityListModel;
use LMWF\Constraint\Struct\EntityModel;
use LMWF\Constraint\Struct\ForeignEntityModel;
use LMWF\Constraint\Struct\IModel;
use LMWF\Constraint\Struct\IntModel;
use LMWF\Constraint\Struct\ListModel;
use LMWF\Constraint\Struct\StringEnumModel;
use LMWF\Constraint\Struct\StringModel;
use LMWF\ErrorHandling\Enum\ExceptionCode;

final readonly class ValidatorFactory
{
    public function create(IModel $model): ITypeValidator
    {
        if ($model instanceof DataArrayModel) {
            return new ArrayValidator($model);
        } elseif ($model instanceof EntityModel) {
            return new ArrayValidator($model);
        } elseif ($model instanceof ForeignEntityModel) {
            return new ForeignEntityValidator($model);
        } elseif ($model instanceof BoolModel) {
            return new BoolValidator($model);
        } elseif ($model instanceof DateTimeModel) {
            return new DateTimeValidator($model);
        } elseif ($model instanceof EntityListModel) {
            return new ListValidator($model);
        } elseif ($model instanceof IntModel) {
            return new IntValidator($model);
        } elseif ($model instanceof ListModel) {
            return new ListValidator($model);
        } elseif ($model instanceof StringModel) {
            return new StringValidator($model);
        } elseif ($model instanceof StringEnumModel) {
            return new StringEnumValidator($model);
        }
        throw new DomainException(
            'Model is not of type known to the validator.',
            ExceptionCode::VALIDATION_VALIDATORFACTORY_MODEL_NOT_SUPPORTED->value,
        );
    }
}
