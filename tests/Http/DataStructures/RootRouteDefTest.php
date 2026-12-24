<?php

declare(strict_types=1);

namespace LMWF\Tests\Http\DataStructures;

use LMWF\ErrorHandling\ExceptionCode;
use LMWF\Http\DataStructures\Access;
use LMWF\Http\DataStructures\RouteDef;
use LMWF\Tests\Example\Role;
use LMWF\Tests\Factory\RouteFactory;
use PHPUnit\Framework\TestCase;

final class RootRouteDefTest extends TestCase
{
    public function testChildrenCanBeMoreRestrictive(): void
    {
        $rootDef = RouteFactory::createRootDef([
            'public' => new RouteDef(roles: Access::Public),
            'members' => new RouteDef(roles: [Role::Admin, Role::Member], children: [
                'inherited' => new RouteDef(),
                'admin' => new RouteDef(roles: [Role::Admin]),
            ]),
        ]);
        self::assertCount(2, $rootDef->def->children);
    }

    public function testChildCannotAddRole(): void
    {
        $this->expectExceptionCode(ExceptionCode::HTTP_DATASTRUCTURES_ROOTROUTEDEF_CHILD_LESS_RESTRICTIVE_THAN_PARENT->value);
        RouteFactory::createRootDef(['_' => new RouteDef(roles: [Role::Admin, Role::Visitor])], roles: [Role::Admin]);
    }

    public function testChildOfRestrictedRouteCannotBePublic(): void
    {
        $this->expectExceptionCode(ExceptionCode::HTTP_DATASTRUCTURES_ROOTROUTEDEF_CHILD_LESS_RESTRICTIVE_THAN_PARENT->value);
        RouteFactory::createRootDef(['_' => new RouteDef(roles: Access::Public)], roles: [Role::Admin]);
    }

    /**
     * The roles must be compared with the closest ancestor defining them, not
     * only with the direct parent.
     */
    public function testAccessIsCheckedThroughInheritance(): void
    {
        $this->expectExceptionCode(ExceptionCode::HTTP_DATASTRUCTURES_ROOTROUTEDEF_CHILD_LESS_RESTRICTIVE_THAN_PARENT->value);
        $this->expectExceptionMessage("'/admin/users/list'");
        RouteFactory::createRootDef([
            'admin' => new RouteDef(roles: [Role::Admin], children: [
                'users' => new RouteDef(children: [
                    'list' => new RouteDef(roles: Access::Public),
                ]),
            ]),
        ]);
    }
}
