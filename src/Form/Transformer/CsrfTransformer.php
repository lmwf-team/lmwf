<?php

declare(strict_types=1);

namespace LMWF\Form\Transformer;

use LMWF\Form\Enum\FormIssueCode;
use LMWF\Form\Struct\FormIssue;
use LMWF\Session\SessionManager;

final readonly class CsrfTransformer implements IFormTransformer
{
    public const CSRF_FORM_ELEMENT_NAME = '_csrf';

    public function __construct(
        private SessionManager $session,
    ) {
    }

    /**
     * @return string|FormIssue The valid CSRF token, or an issue if the
     * submitted one is missing or wrong. It must not be ignored, as nothing
     * else prevents the form from being processed.
     */
    #[\NoDiscard('the form must be refused if a FormIssue is returned')]
    #[\Override]
    public function transformSubmittedData(array $parsedPayload, array $uploadedFiles): string|FormIssue
    {
        if (!key_exists(self::CSRF_FORM_ELEMENT_NAME, $parsedPayload)) {
            return new FormIssue(FormIssueCode::MalformedInput, self::CSRF_FORM_ELEMENT_NAME);
        }
        $submittedCsrf = $parsedPayload[self::CSRF_FORM_ELEMENT_NAME];
        if (!is_string($submittedCsrf) || !hash_equals($this->session->getCsrf(), $submittedCsrf)) {
            return new FormIssue(FormIssueCode::WrongCsrf, self::CSRF_FORM_ELEMENT_NAME);
        }

        return $this->session->getCsrf();
    }
}
