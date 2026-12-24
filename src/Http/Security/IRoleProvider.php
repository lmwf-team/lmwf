<?php

declare(strict_types=1);

namespace LMWF\Http\Security;

/**
 * Tells which roles the current user has. To be implemented by the app.
 */
interface IRoleProvider
{
    /**
     * Only called for routes restricted to some roles.
     *
     * @return list<IRole> The roles of the user sending the request, whether
     * they are logged in or not. If empty, the user can only access public
     * routes.
     */
    public function getCurrentUserRoles(): array;
}
