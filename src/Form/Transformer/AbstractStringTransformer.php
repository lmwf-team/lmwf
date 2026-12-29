<?php

declare(strict_types=1);

namespace LMWF\Form\Transformer;

use LMWF\Form\Enum\FormIssueCode;
use LMWF\Form\Struct\FormIssue;

abstract readonly class AbstractStringTransformer
{
    public function __construct(
        private string $name,
    ) {
    }

    /**
     * @param array<mixed> $parsedPayload
     * @return string|null|FormIssue The submitted, non-empty string, null if
     * the string is empty, or an issue if there is no input with the specified
     * name or if its value is not a valid UTF-8 string. Browsers always send
     * valid UTF-8, and the database would refuse anything else.
     */
    public function extractTextInput(array $parsedPayload): null|string|FormIssue
    {
        $value = $parsedPayload[$this->name] ?? null;
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            return new FormIssue(FormIssueCode::MalformedInput, $this->name);
        }

        return '' !== $value ? $value : null;
    }
}
