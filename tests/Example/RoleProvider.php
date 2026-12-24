<?php

declare(strict_types=1);

namespace LMWF\Tests\Example;

use LMWF\Http\Security\IRoleProvider;
use LMWF\Session\SessionManager;

final readonly class RoleProvider implements IRoleProvider
{
    public const string ADMIN_USERNAME = 'admin';

    public function __construct(
        private SessionManager $session,
    ) {
    }

    /**
     * A real app would typically fetch the roles from its database.
     */
    #[\Override]
    public function getCurrentUserRoles(): array
    {
        return match ($this->session->getCurrentUsername()) {
            null => [Role::Visitor],
            self::ADMIN_USERNAME => [Role::Admin, Role::Member],
            default => [Role::Member],
        };
    }
}
