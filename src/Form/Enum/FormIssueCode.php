<?php

declare(strict_types=1);

namespace LMWF\Form\Enum;

enum FormIssueCode
{
    /**
     * A field is missing, or its value cannot have been submitted by the form.
     * PHP also ignores all the fields of a request bigger than its
     * `post_max_size` setting, including the CSRF token.
     */
    case MalformedInput;

    /**
     * Either the session expired or was renewed after the form was displayed,
     * or the form was submitted by another website.
     */
    case WrongCsrf;
}
