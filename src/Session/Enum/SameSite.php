<?php

declare(strict_types=1);

namespace LMWF\Session\Enum;

/**
 * Whether the browser sends the session cookie with requests coming from
 * another site.
 */
enum SameSite: string
{
    /**
     * Only when the user follows a link to the app.
     */
    case Lax = 'Lax';

    /**
     * Never. A logged-in user following a link to the app from another site
     * appears as logged out on the first page.
     */
    case Strict = 'Strict';
}
