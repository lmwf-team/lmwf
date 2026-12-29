<?php

declare(strict_types=1);

namespace LMWF\Form\Struct;

use LMWF\Form\Enum\FormIssueCode;

/**
 * The reason why a submitted form is refused as a whole. A value that is only
 * invalid (e.g. InvalidDateTime) is refused by the validator instead, so that
 * the user can correct it.
 */
final readonly class FormIssue
{
    /**
     * @param string $fieldName The name of the field that caused the issue.
     */
    public function __construct(
        public FormIssueCode $code,
        public string $fieldName,
    ) {
    }
}
