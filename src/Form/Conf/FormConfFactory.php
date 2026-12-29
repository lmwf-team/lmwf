<?php

declare(strict_types=1);

namespace LMWF\Form\Conf;

use InvalidArgumentException;
use LMWF\Constraint\Struct\ArrayModel;
use LMWF\Constraint\Struct\BoolModel;
use LMWF\Constraint\Struct\DateTimeModel;
use LMWF\Constraint\Struct\ILengthModel;
use LMWF\Constraint\Struct\IntModel;
use LMWF\Constraint\Struct\IScalarModel;
use LMWF\Constraint\Struct\StringEnumModel;
use LMWF\Constraint\Struct\StringModel;
use LMWF\ErrorHandling\Enum\ExceptionCode;
use LMWF\Form\Defaults\IDefaultCallable;
use LMWF\Form\Defaults\SlugDefaultCallable;
use LMWF\Form\Struct\FormFieldConf;
use LMWF\Form\Enum\FormFieldType;
use UnexpectedValueException;

/**
 * @todo Create FormConf class? Inheriting AppObject or using traits?
 * @phpstan-import-type fieldvalues from FormFieldConf
 * @phpstan-type fieldconfparams array{
 *   label: string,
 *   autocomplete?: null|string,
 *   default?: array{slug: non-decimal-int-string},
 *   id?: string,
 *   required?: bool,
 *   type?: string,
 *   values?: null|fieldvalues,
 * }
 */
final readonly class FormConfFactory
{
    public const AUTOCOMPLETE_KN = 'autocomplete';
    public const DEFAULT_KN = 'default';
    public const DEFAULT_SLUG_KN = 'slug';
    public const ID_KN = 'id';
    public const IGNORE_KN = 'ignore';
    public const LABEL_KN = 'label';
    public const REQUIRED_KN = 'required';
    public const TYPE_KN = 'type';
    public const VALUES_KN = 'values';

    /**
     * @param array<string, fieldconfparams|array{ignore: true}> $formConfParams
     * @return array<string, FormFieldConf>
     */
    public function createConf(ArrayModel $model, array $formConfParams): array
    {
        $formConf = [];
        $processedFieldIds = [];
        $properties = $model->properties;
        foreach ($formConfParams as $fieldId => $fieldConfParams) {
            $processedFieldIds[] = $fieldId;
            if (key_exists(self::IGNORE_KN, $fieldConfParams) && true === $fieldConfParams[self::IGNORE_KN]) {
                continue;
            }
            $model = key_exists($fieldId, $properties) ? $properties[$fieldId] : null;
            if (null !== $model && !$model instanceof IScalarModel) {
                $modelClass = get_class($model);
                throw new InvalidArgumentException(
                    "Property '$fieldId' has model that is not supported ($modelClass).",
                    code: ExceptionCode::FORM_CONF_FORMCONFFACTORY_MODEL_NOT_SUPPORTED->value,
                );
            }
            $formConf[$fieldId] = $this->createFormFieldConf($model, $fieldConfParams);
        }
        foreach (array_keys($properties) as $pId) {
            if (false === in_array($pId, $processedFieldIds, strict: true)) {
                throw new InvalidArgumentException(
                    "A property of the model ('$pId') wasn't configured for the form.",
                    ExceptionCode::FORM_CONF_FORMCONFFACTORY_PROPERTY_NOT_CONFIGURED->value,
                );
            }
        }
        return $formConf;
    }

    /**
     * @param fieldconfparams $fieldConfParams
     */
    private function createFormFieldConf(?IScalarModel $model, array $fieldConfParams): FormFieldConf
    {
        $defaultFn = key_exists(self::DEFAULT_KN, $fieldConfParams) ? $this->getCallback($fieldConfParams[self::DEFAULT_KN]) : null;
        $isRequired = null === $defaultFn ?
            (
                key_exists(self::REQUIRED_KN, $fieldConfParams) ?
                    $fieldConfParams[self::REQUIRED_KN] :
                    (null === $model ? true : !$model->isNullable)
            ) :
            false;

        $rangeConstraint = null;
        if ($model instanceof ILengthModel and null !== $model->rangeConstraint) {
            $rangeConstraint = $model->rangeConstraint;
        }

        $type = $this->getType($fieldConfParams, $model);

        return new FormFieldConf(
            $fieldConfParams[self::LABEL_KN],
            $fieldConfParams[self::AUTOCOMPLETE_KN] ?? null,
            $defaultFn,
            $fieldConfParams[self::ID_KN] ?? null,
            $isRequired,
            $rangeConstraint,
            $type,
            $fieldConfParams[self::VALUES_KN] ?? null,
            $model instanceof StringEnumModel ? $model : null,
        );
    }

    /**
     * @param array{slug: non-decimal-int-string, ...} $defaultConf
     * @return IDefaultCallable<mixed>
     * @todo Type hint with callable instead of Closure?
     */
    private function getCallback(array $defaultConf): IDefaultCallable
    {
        return new SlugDefaultCallable($defaultConf[self::DEFAULT_SLUG_KN]);
    }

    /**
     * @param fieldconfparams $fieldConfParams
     */
    private function getType(array $fieldConfParams, ?IScalarModel $model): FormFieldType
    {
        if (key_exists(self::TYPE_KN, $fieldConfParams)) {
            return FormFieldType::fromString($fieldConfParams[self::TYPE_KN]);
        } elseif (null !== $model) {
            return $this->getTypeFromModel($model);
        }
        throw new InvalidArgumentException(
            'Both the type and the model cannot be null as the type of the form field must be set.',
            ExceptionCode::FORM_CONF_FORMCONFFACTORY_TYPE_AND_MODEL_MISSING->value,
        );
    }

    private function getTypeFromModel(IScalarModel $model): FormFieldType
    {
        if ($model instanceof BoolModel) {
            return FormFieldType::Checkbox;
        } elseif ($model instanceof DateTimeModel) {
            return FormFieldType::Date;
        } elseif ($model instanceof IntModel) {
            return FormFieldType::Int;
        } elseif ($model instanceof StringModel and null !== $model->uploadedImageConstraint) {
            return FormFieldType::Img;
        } elseif ($model instanceof StringModel) {
            return FormFieldType::Text;
        } elseif ($model instanceof StringEnumModel) {
            return FormFieldType::Text;
        }
        throw new UnexpectedValueException(
            'Model of type ' . get_class($model) . ' is not supported.',
            ExceptionCode::FORM_CONF_FORMCONFFACTORY_NO_TYPE_FOR_MODEL->value,
        );
    }
}
