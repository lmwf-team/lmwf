<?php

declare(strict_types=1);

namespace LMWF\Form\Transformer;

use UnexpectedValueException;
use LMWF\Form\Defaults\IDefaultCallable;

final class ArrayTransformer implements IFormTransformer
{
    /**
     * @param array<string, IFormTransformer> $fieldTransformers
     * @param array<string, IDefaultCallable<mixed>> $fieldDefaults Array that can be
     * empty. For any of the field defined in $fieldTransformers can be
     * associated default callable, that sets its value in case its transformer
     * evaluates to null.
     */
    public function __construct(
        private array $fieldTransformers,
        private ?CsrfTransformer $csrf = null,
        private array $fieldDefaults = [],
        private ?string $name = null,
    ) {
    }

    /**
     * @return array<string, mixed> An empty array if no data was submitted, or an associate
     * arrays of transformed submitted data mapped by $fieldTransformers keys.
     */
    #[\Override]
    public function transformSubmittedData(array $parsedPayload, array $uploadedFiles): array
    {
        // Even if this transformer has a name, $parsedPayload[$this->name] might
        // still not exist if it contains fields that are not included in the
        // submitted value because they evaluate to false (checkboxes).
        $relevantParsedBody = null === $this->name ? $parsedPayload : ($parsedPayload[$this->name] ?? []);
        $relevantUploadedFiles = null === $this->name ? $uploadedFiles : ($uploadedFiles[$this->name] ?? []);

        if (!is_array($relevantParsedBody) || !is_array($relevantUploadedFiles)) {
            throw new UnexpectedValueException("The form with name {$this->name} is expected to be an array, got {get_class($this->name)} instead.");
        }

        // Must be done first, as transforming a field can have side effects, such as
        // saving an uploaded image.
        if (null !== $this->csrf) {
            $this->csrf->transformSubmittedData($relevantParsedBody, $relevantUploadedFiles);
        }

        $formData = [];
        $nullFieldNames = [];
        foreach ($this->fieldTransformers as $fieldName => $fieldTransformer) {
            $formData[$fieldName] = $fieldTransformer->transformSubmittedData(
                $relevantParsedBody,
                $relevantUploadedFiles,
            );
            if (null === $formData[$fieldName]) {
                $nullFieldNames[] = $fieldName;
            }
        }
        foreach ($nullFieldNames as $fieldName) {
            if (key_exists($fieldName, $this->fieldDefaults)) {
                $formData[$fieldName] = $this->fieldDefaults[$fieldName]->generateValue($formData);
            }
        }
        return $formData;
    }
}
