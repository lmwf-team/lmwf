<?php

declare(strict_types=1);

namespace LMWF\Form\Transformer;

use LMWF\Form\Enum\FormIssueCode;
use LMWF\Form\Struct\FormIssue;

final readonly class CheckboxTransformer implements IFormTransformer
{
    public function __construct(
        private string $name,
    ) {
    }

    #[\Override]
    public function transformSubmittedData(array $parsedPayload, array $uploadedFiles): bool|FormIssue
    {
        if (!key_exists($this->name, $parsedPayload)) {
            return false;
        }
        if ('on' === $parsedPayload[$this->name]) {
            return true;
        }
        return new FormIssue(FormIssueCode::MalformedInput, $this->name);
    }
}
