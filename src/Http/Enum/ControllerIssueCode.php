<?php

declare(strict_types=1);

namespace LMWF\Http\Enum;

enum ControllerIssueCode
{
    case AlreadyAuthenticated;
    case ResourceNotFound;
    case Unspecified;
    case AccessDenied;
    case UnsupportedMethod;

    /** A form was submitted with missing fields, or impossible values. */
    case MalformedForm;

    /** A form was submitted with a wrong CSRF token. */
    case WrongCsrf;
}
