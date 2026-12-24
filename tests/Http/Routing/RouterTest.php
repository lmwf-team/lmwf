<?php

declare(strict_types=1);

namespace LMWF\Tests\Http\Routing;

use DomainException;
use LMWF\Http\Routing\Route;
use LMWF\DataStructures\Page;
use LMWF\ErrorHandling\ExceptionCode;
use LMWF\Http\Controller\Issue\RouteNotFoundIssue;
use LMWF\Http\Controller\Issue\RoutingParamIssue;
use LMWF\Http\Controller\Issue\RoutingParamIssueCode;
use LMWF\Http\DataStructures\Access;
use LMWF\Http\DataStructures\EntTitle;
use LMWF\Http\DataStructures\PageConf;
use LMWF\Http\DataStructures\RootRouteDef;
use LMWF\Http\DataStructures\RouteDef;
use LMWF\Http\Factory\PageEntTitleErr;
use LMWF\Http\Factory\PageFactory;
use LMWF\Http\Routing\EntPageTitleFormatter;
use LMWF\Http\Routing\FormatErr;
use LMWF\Http\Routing\Router;
use LMWF\Tests\Example\Role;
use LMWF\Tests\Factory\PageParamFactory;
use LMWF\Tests\Factory\RouteFactory;
use LMWF\Tests\Mocks\ContainerMock;
use LMWF\Tests\Mocks\OkController;
use LMWF\Tests\Mocks\UnderscoreController;
use LMWF\Tests\Mocks\UserRepo;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    private Router $router;

    #[\Override]
    public function setUp(): void
    {
        $this->router = new Router();
    }

    public function testEmptyPath(): void
    {
        // sar <3
        $rootDef = RouteFactory::createRootDef();

        $expectedRoute = new Route($rootDef->def, parent: null, seg: '');
        self::assertTrue($expectedRoute->isEqual($this->router->getRouteFromPath($rootDef, '')));
        self::assertTrue($expectedRoute->isEqual($this->router->getRouteFromPath($rootDef, '/')));
    }

    /**
     * An exception should be thrown by the parser if the passed path is not a
     * valid absolute path, or an empty string.
     */
    public function testNonAbsolutePath(): void
    {
        $rootDef = RouteFactory::createRootDef();

        $this->expectExceptionCode(ExceptionCode::HTTP_ROUTING_ROUTER_GIVEN_PATH_IS_NOT_ABSOLUTE->value);

        $this->router->getRouteFromPath($rootDef, 'test');
    }

    public function testNonExistingRoute(): void
    {

        $rootDef = RouteFactory::createRootDef([
            '_' => new RouteDef(noParamConf: null)
        ]);

        self::assertEquals(
            new RouteNotFoundIssue('test'),
            $this->router->getRouteFromPath($rootDef, '/test'),
        );
    }

    public function testNOfParamsTooHigh(): void
    {

        $rootDef = RouteFactory::createRootDef();
        $rootRoute = new Route($rootDef->def, parent: null, seg: '');

        self::assertEquals(
            new RoutingParamIssue(RoutingParamIssueCode::TooManyParams, $rootRoute->def, 1),
            $this->router->getRouteFromPath($rootDef, '/_'),
        );
    }

    public function testRouteIdWithSpecialChars(): void
    {
        $subRouteDef = RouteFactory::createDef();
        $rootDef = RouteFactory::createRootDef([
            $seg = 'c’est mon idée de route !' => $subRouteDef,
        ]);
        $rootRoute = new Route($rootDef->def, parent: null, seg: '');

        $expectedRoute = new Route($subRouteDef, $rootRoute, $seg);
        self::assertTrue($expectedRoute->isEqual($this->router->getRouteFromPath($rootDef, "/{$seg}")));
    }

    public function testSubRoutes(): void
    {
        $sub1SubRouteDef = RouteFactory::createDef();
        $sub2SubRouteDef = new RouteDef(params: [null, null]);
        $rootDef = RouteFactory::createRootDef([
            $seg1 = 'sub1' => $sub1SubRouteDef,
            $seg2 = 'sub2' => $sub2SubRouteDef,
        ]);
        $rootRoute = new Route($rootDef->def, parent: null, seg: '');

        $route1Excepted = new Route($sub1SubRouteDef, $rootRoute, $seg1);
        self::assertTrue($route1Excepted->isEqual($this->router->getRouteFromPath($rootDef, "/$seg1")));

        $route2Params0Expected = new Route($sub2SubRouteDef, $rootRoute, $seg2);
        self::assertTrue($route2Params0Expected->isEqual($this->router->getRouteFromPath($rootDef, "/$seg2")));

        $route2Params1Expected = new Route($sub2SubRouteDef, $rootRoute, $seg2, ['param1']);
        self::assertTrue($route2Params1Expected->isEqual($this->router->getRouteFromPath($rootDef, "/$seg2/param1")));

        $route2Params2Expected = new Route($sub2SubRouteDef, $rootRoute, $seg2, ['param1', 'param2']);
        self::assertTrue($route2Params2Expected->isEqual($this->router->getRouteFromPath($rootDef, "/$seg2/param1/param2")));
    }

    public function testWildcard(): void
    {
        $rootDef = RouteFactory::createRootDef([
            '_' => $parentDef = new RouteDef(children: [
                '*' => $def = new RouteDef(new PageConf(
                    UnderscoreController::class,
                    new EntTitle(UserRepo::class, '{{ name }}'),
                )),
                '' => $emptyStrDef = new RouteDef()
            ])
        ]);
        $parentRoute = new Route($parentDef, new Route($rootDef->def, parent: null, seg: ''), '_');

        $wildcardRouteExpected = new Route(
            $def,
            $parentRoute,
            UserRepo::USER_ID,
        );
        self::assertEquals($wildcardRouteExpected, $this->router->getRouteFromPath($rootDef, '/_/' . UserRepo::USER_ID));

        $emptyStrRouteExpected = new Route($emptyStrDef, $parentRoute, seg: '');
        self::assertEquals($emptyStrRouteExpected, $this->router->getRouteFromPath($rootDef, '/_/'));
    }

    public function testSettingsAreInherited(): void
    {
        $rootDef = RouteFactory::createRootDef([
            'admin' => new RouteDef(roles: [Role::Admin], isIndexed: false, isInHierarchy: false, children: [
                'users' => new RouteDef(children: [
                    '*' => new RouteDef(),
                    'indexed' => new RouteDef(isIndexed: true),
                ]),
            ]),
            'home' => new RouteDef(),
        ]);

        foreach (['/admin', '/admin/users', '/admin/users/1'] as $path) {
            $route = $this->getRoute($rootDef, $path);
            self::assertSame([Role::Admin], $route->roles);
            self::assertFalse($route->isIndexed);
            self::assertFalse($route->isInHierarchy);
        }

        $indexedRoute = $this->getRoute($rootDef, '/admin/users/indexed');
        self::assertSame([Role::Admin], $indexedRoute->roles);
        self::assertTrue($indexedRoute->isIndexed);
        self::assertFalse($indexedRoute->isInHierarchy);

        $homeRoute = $this->getRoute($rootDef, '/home');
        self::assertSame(Access::Public, $homeRoute->roles);
        self::assertTrue($homeRoute->isIndexed);
        self::assertTrue($homeRoute->isInHierarchy);
    }

    private function getRoute(RootRouteDef $rootDef, string $path): Route
    {
        $route = $this->router->getRouteFromPath($rootDef, $path);
        self::assertInstanceOf(Route::class, $route);
        return $route;
    }
}
