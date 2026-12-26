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
}
