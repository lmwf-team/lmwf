<?php

declare(strict_types=1);

namespace LMWF\Form\Transformer;

use LMWF\ErrorHandling\Log;
use LMWF\Form\Defaults\IDefaultCallable;
use LMWF\Form\Enum\FormIssueCode;
use LMWF\Form\Struct\FormIssue;

final readonly class ArrayTransformer implements IFormTransformer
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
     * @return array<string, mixed>|FormIssue An associative array of transformed
     * submitted data mapped by $fieldTransformers keys, which still has to be
     * validated, or an issue if the form must be refused as a whole. The issue
     * must not be ignored, including for a form without any field, as it is the
     * result of checking the CSRF token.
     */
    #[\NoDiscard('the form must be refused if a FormIssue is returned')]
    #[\Override]
    public function transformSubmittedData(array $parsedPayload, array $uploadedFiles): array|FormIssue
    {
        // Even if this transformer has a name, $parsedPayload[$this->name] might
        // still not exist if it contains fields that are not included in the
        // submitted value because they evaluate to false (checkboxes).
        $relevantParsedBody = null === $this->name ? $parsedPayload : ($parsedPayload[$this->name] ?? []);
        $relevantUploadedFiles = null === $this->name ? $uploadedFiles : ($uploadedFiles[$this->name] ?? []);

        if (!is_array($relevantParsedBody) || !is_array($relevantUploadedFiles)) {
            return $this->refuse(new FormIssue(FormIssueCode::MalformedInput, $this->name ?? ''));
        }

        // Must be done first, as transforming a field can have side effects, such as
        // saving an uploaded image.
        if (null !== $this->csrf) {
            $csrf = $this->csrf->transformSubmittedData($relevantParsedBody, $relevantUploadedFiles);
            if ($csrf instanceof FormIssue) {
                return $this->refuse($csrf);
            }
        }

        $formData = [];
        $nullFieldNames = [];
        foreach ($this->fieldTransformers as $fieldName => $fieldTransformer) {
            $value = $fieldTransformer->transformSubmittedData(
                $relevantParsedBody,
                $relevantUploadedFiles,
            );
            if ($value instanceof FormIssue) {
                return $this->refuse($value);
            }
            $formData[$fieldName] = $value;
            if (null === $value) {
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

    /**
     * Log the issue, as it can also be caused by a field that the developer
     * forgot to add to the HTML form.
     */
    private function refuse(FormIssue $issue): FormIssue
    {
        Log::warn("Refused a submitted form: {$issue->code->name} for the field '{$issue->fieldName}'.");
        return $issue;
    }
}
