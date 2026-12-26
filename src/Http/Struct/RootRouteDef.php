<?php

declare(strict_types=1);

namespace LMWF\Http\Struct;

use InvalidArgumentException;
use LMWF\ErrorHandling\Enum\ExceptionCode;
use LMWF\Http\Enum\Access;
use LMWF\Http\Enum\Inherit;
use LMWF\Http\Security\IRole;

/**
 * The definition of the root route, ancestor of all the others.
 *
 * As it has no parent, it cannot inherit any setting: they must all be defined.
 * It cannot accept parameters either.
 */
final readonly class RootRouteDef
{
    public RouteDef $def;

    /**
     * @param non-empty-list<IRole>|Access $roles Roles allowed to access the
     * root route, and its descendants unless they are more restrictive.
     * @param array<string, RouteDef> $children The child routes, indexed by the
     * path segment through which they are accessed.
     */
    public function __construct(
        array|Access $roles,
        bool $isIndexed,
        bool $isInHierarchy,
        ?PageConf $page = null,
        array $children = [],
    ) {
        $this->def = new RouteDef(
            $page,
            children: $children,
            roles: $roles,
            isIndexed: $isIndexed,
            isInHierarchy: $isInHierarchy,
        );

        $this->checkChildrenAccess($this->def, $roles, '');
    }

    /**
     * Checks that no route is accessible to users who cannot access its parent.
     *
     * @param non-empty-list<IRole>|Access $roles The roles of the definition,
     * once inheritance has been resolved.
     */
    private function checkChildrenAccess(RouteDef $def, array|Access $roles, string $path): void
    {
        foreach ($def->children as $seg => $child) {
            $childPath = "$path/$seg";
            $childRoles = $child->roles instanceof Inherit ? $roles : $child->roles;

            if (is_array($roles)) {
                if ($childRoles instanceof Access) {
                    throw new InvalidArgumentException(
                        "The route definition '$childPath' is public but its parent is restricted to some roles.",
                        ExceptionCode::HTTP_STRUCT_ROOTROUTEDEF_CHILD_LESS_RESTRICTIVE_THAN_PARENT->value,
                    );
                }
                $addedRoles = array_filter($childRoles, fn ($role) => !in_array($role, $roles, strict: true));
                if ([] !== $addedRoles) {
                    throw new InvalidArgumentException(
                        "The route definition '$childPath' allows roles its parent does not: '" . implode("', '", array_map(fn ($role) => $role->name, $addedRoles)) . "'.",
                        ExceptionCode::HTTP_STRUCT_ROOTROUTEDEF_CHILD_LESS_RESTRICTIVE_THAN_PARENT->value,
                    );
                }
            }

            $this->checkChildrenAccess($child, $childRoles, $childPath);
        }
    }
}
