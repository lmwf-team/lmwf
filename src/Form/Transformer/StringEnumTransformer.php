<?php

declare(strict_types=1);

namespace LMWF\Form\Transformer;

use BackedEnum;
use LMWF\Constraint\Struct\StringEnumModel;
use LMWF\Form\Struct\FormIssue;
use LMWF\Form\Struct\NonExistingEnumCase;

final readonly class StringEnumTransformer extends AbstractStringTransformer implements IFormTransformer
{
    public function __construct(
        private StringEnumModel $model,
        string $name,
    ) {
        parent::__construct($name);
    }

    #[\Override]
    public function transformSubmittedData(array $parsedPayload, array $uploadedFiles): null|BackedEnum|FormIssue|NonExistingEnumCase
    {
        $submittedStr = parent::extractTextInput($parsedPayload);
        if (!is_string($submittedStr)) {
            return $submittedStr;
        }
        foreach ($this->model->cases as $case) {
            if ($case->value === $submittedStr) {
                return $case;
            }
        }
        return new NonExistingEnumCase($submittedStr);
    }
}
