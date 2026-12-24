<?php

declare(strict_types=1);

namespace LMWF\Tests\Factory;

use LMWF\Http\DataStructures\Access;
use LMWF\Http\DataStructures\PageConf;
use LMWF\Http\DataStructures\RootRouteDef;
use LMWF\Http\DataStructures\RouteDef;
use LMWF\Http\Routing\Route;
use LMWF\Http\Security\IRole;

final readonly class RouteFactory
{
    /**
     * @param array<string, RouteDef> $children
     * @param non-empty-list<IRole>|Access $roles
     */
    public static function createRootDef(
        array $children = [],
        ?PageConf $page = null,
        array|Access $roles = Access::Public,
        bool $isIndexed = true,
        bool $isInHierarchy = true,
    ): RootRouteDef {
        return new RootRouteDef($roles, $isIndexed, $isInHierarchy, $page, $children);
    }

    /**
     * @param array<string, RouteDef> $children
     */
    public static function createRootRoute(
        array $children = [],
        ?PageConf $page = null,
    ): Route {
        return new Route(self::createRootDef($children, $page)->def, parent: null, seg: '');
    }

    /**
     * @param array<string, RouteDef> $children
     */
    public static function createDef(array $children = []): RouteDef
    {
        return new RouteDef(PageParamFactory::createStaticConf(), children: $children);
    }
}
