<?php

declare(strict_types=1);

namespace LMWF\Form;

use DomainException;
use InvalidArgumentException;
use LMWF\ErrorHandling\Enum\ExceptionCode;
use LMWF\Form\Conf\FormConfFactory;
use LMWF\Form\Struct\FormFieldConf;
use LMWF\Form\Enum\FormFieldType;
use LMWF\Form\Transformer\ArrayTransformer;
use LMWF\Form\Transformer\CheckboxTransformer;
use LMWF\Form\Transformer\CsrfTransformer;
use LMWF\Form\Transformer\DateTimeTransformer;
use LMWF\Form\Transformer\ImgFileTransformer;
use LMWF\Form\Transformer\IFormTransformer;
use LMWF\Form\Transformer\IntTransformer;
use LMWF\Form\Transformer\StringTransformer;
use LMWF\Constraint\Struct\ArrayModel;
use LMWF\Constraint\Struct\BoolModel;
use LMWF\Constraint\Struct\DateTimeModel;
use LMWF\Constraint\Struct\EntityListModel;
use LMWF\Constraint\Struct\ForeignEntityModel;
use LMWF\Constraint\Struct\IModel;
use LMWF\Constraint\Struct\IntModel;
use LMWF\Constraint\Struct\ListModel;
use LMWF\Constraint\Struct\StringModel;
use LMWF\File\FileService;
use LMWF\Form\Transformer\StringEnumTransformer;
use LogicException;
use StringBackedEnum;
use UnexpectedValueException;

/**
 * Creates transformers for converting data received from a form submission into
 * app data, based on its form configuration: a FormFieldConf or a dict of
 * FormFieldConf (array<string, FormFieldConf>).
 *
 * Why not transforming it from a model directly? This is because the model is
 * used to validate the data.
 *
 * @phpstan-import-type fieldconfparams from FormConfFactory
 */
final class FormFactory
{
    public const CSRF_FORM_ELEMENT_NAME = '_csrf';

    /**
     * @param ?FileService $fileService Only needed for forms with images.
     */
    public function __construct(
        private CsrfTransformer $csrfTransformer,
        private FormConfFactory $formConfFactory,
        private ?FileService $fileService = null,
    ) {
    }

    /**
     * @param array<string, fieldconfparams|array{ignore: true}> $formConfParams
     */
    public function createForm(ArrayModel $model, array $formConfParams = []): ArrayTransformer
    {
        $formConf = $this->formConfFactory->createConf($model, $formConfParams);
        return $this->createFormTransformer($formConf, null);
    }

    public function createFieldTransformer(
        FormFieldConf $fieldConf,
        ?string $name = null,
    ): IFormTransformer {
        if (null === $name) {
            throw new InvalidArgumentException('A name must be provided for non-array transformers.');
        }

        if (null !== $fieldConf->stringEnumModel) {
            return new StringEnumTransformer($fieldConf->stringEnumModel, $name);
        }
        if (in_array($fieldConf->type, [FormFieldType::Text, FormFieldType::Textarea, FormFieldType::Pwd], strict: true)) {
            return new StringTransformer($name);
        }

        return match ($fieldConf->type) {
            FormFieldType::Img => new ImgFileTransformer(
                $this->fileService ?? throw new LogicException(
                    "The form field '$name' is an image, but the app is not configured to handle uploaded files. Provide a FileConf to Kernel::init().",
                    ExceptionCode::FORM_FORMFACTORY_FILE_SERVICE_MISSING->value,
                ),
                $name,
            ),
            FormFieldType::Checkbox => new CheckboxTransformer($name),
            FormFieldType::Date => new DateTimeTransformer($name),
            FormFieldType::Int => new IntTransformer($name),
            // PHPStan should prevent this.
            // default => throw new UnexpectedValueException('Received unknown form field configuration type: ' . $fieldConf->type->value),
        };
    }

    /**
     * @param array<string, FormFieldConf> $formConf
     */
    public function createFormTransformer(
        array $formConf,
        ?string $name = null,
        bool $withCsrf = true,
    ): ArrayTransformer {
        $fieldTransformers = [];
        $fieldDefaults = [];
        foreach ($formConf as $fieldName => $fieldConf) {
            $fieldTransformers[$fieldName] = $this->createFieldTransformer(
                $fieldConf,
                $fieldName,
            );
            if (null !== $fieldConf->default) {
                $fieldDefaults[$fieldName] = $fieldConf->default;
            }
        }
        return new ArrayTransformer(
            $fieldTransformers,
            $withCsrf ? $this->csrfTransformer : null,
            $fieldDefaults,
            $name,
        );
    }
}
