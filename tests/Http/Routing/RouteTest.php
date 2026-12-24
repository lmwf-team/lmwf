<?php

declare(strict_types=1);

namespace LMWF\Tests\Http\Routing;

use LMWF\Http\DataStructures\RouteDef;
use LMWF\Http\Routing\Route;
use PHPUnit\Framework\TestCase;
use InvalidArgumentException;
use LMWF\DataStructures\Page;
use LMWF\ErrorHandling\ExceptionCode;
use LMWF\Http\DataStructures\Access;
use LMWF\Http\DataStructures\EntTitle;
use LMWF\Http\DataStructures\PageConf;
use LMWF\Http\Factory\PageFactory;
use LMWF\Http\Routing\EntPageTitleFormatter;
use LMWF\Tests\Factory\HttpConfFactory;
use LMWF\Tests\Factory\PageParamFactory;
use LMWF\Tests\Factory\RouteFactory;
use LMWF\Tests\Mocks\ContainerMock;
use LMWF\Tests\Mocks\Controller1;
use LMWF\Tests\Mocks\Controller2;
use LMWF\Tests\Mocks\UserRepo;

final class RouteTest extends TestCase
{
    const BASE_URL = 'https://example.org';

    private PageFactory $pageFactory;

    #[\Override]
    public function setUp(): void
    {
        $this->pageFactory = new PageFactory(
            new EntPageTitleFormatter(
                new ContainerMock([
                    UserRepo::class => new UserRepo(),
                ]),
            ),
            HttpConfFactory::create(self::BASE_URL),
        );
    }

    /**
     * Instantiation.
     */

    public function testConstructorWhenNOfParamsTooHigh(): void
    {
        $rootDef = new RouteDef();

        $this->expectException(InvalidArgumentException::class);
        new Route($rootDef, parent: null, seg: '', params: ['_']);
    }

    public function testConstructorWhenParamsIsNotAList(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Route(RouteFactory::createDef(), parent: null, seg: '', params: [1 => 'args1']);
    }

    public function testConstructorWithParentWithSameRouteDef(): void
    {
        // Defines all the settings, so that it can be used as the root route.
        $subDef = new RouteDef(
            children: ['_' => new RouteDef()],
            roles: Access::Public,
            isIndexed: true,
            isInHierarchy: true,
        );

        // @todo Code
        $this->expectException(InvalidArgumentException::class);
        new Route($subDef, new Route($subDef, parent: null, seg: ''), seg: '_');
    }

    public function testConstructorWhenRootInherits(): void
    {
        $this->expectExceptionCode(ExceptionCode::HTTP_ROUTING_ROUTE_ROOT_ROUTE_CANNOT_INHERIT->value);
        new Route(new RouteDef(), parent: null, seg: '');
    }

    // @todo Test that a route cannot be instantiated with a seg that is not
    // defined by its parent.

    // @todo Check that a route parent is indeed its direct parent in case the
    // route has at least one parameter.

    // @todo Check that there is a conf defined for each parameter.

        /**
     * Checks that an exception is thrown if the root route is assigned a
     * non-empty seg.
     */
    public function testConstructorWhenRootHasNonEmptySeg(): void
    {
        $this->expectExceptionCode(ExceptionCode::HTTP_ROUTING_ROUTE_ROOT_ROUTE_HAS_NON_EMPTY_SEG->value);
        new Route(
            new RouteDef(noParamConf: null),
            parent: null,
            seg: 'seg',
        );
    }

    /**
     * Checks that an exception is thrown if the root route has a child route
     * assigned to an empty seg.
     */
    public function testConstructorWhenRootHasEmptySegChild(): void
    {
        $this->expectExceptionCode(
            ExceptionCode::HTTP_ROUTING_ROUTE_ROOT_ROUTE_HAS_CHILD_WITH_EMPTY_SEG->value,
        );
        new Route(
            new RouteDef(children: [
                '' => new RouteDef(noParamConf: null)
            ]),
            seg: '',
            parent: null,
        );
    }

    /**
     * Checks that the root route cannot accept parameters.
     */
    public function testConstructorWhenRootHasParams(): void
    {
        $this->expectExceptionCode(
            ExceptionCode::HTTP_ROUTING_ROUTE_ROOT_ROUTE_ACCEPTS_PARAMS->value,
        );
        new Route(
            new RouteDef(params: [
                0 => PageParamFactory::createStaticConf(),
            ]),
            parent: null,
            seg: '',
        );
    }


    /**
     * Test isEqual.
     */


    public function testEqualityWithTheSameRoute(): void
    {
        $route = RouteFactory::createRootRoute();
        self::assertTrue($route->isEqual($route));
    }

    public function testEqualityWithIdenticalRoute(): void
    {
        $def = RouteFactory::createRootDef()->def;
        $route1 = new Route($def, null, '');
        $route2 = new Route($def, null, '');
        self::assertTrue($route1->isEqual($route2));
        self::assertTrue($route2->isEqual($route1));
    }

    public function testEqualityWithIdenticalRouteWithParents(): void
    {
        $def = RouteFactory::createRootDef()->def;
        $route1 = new Route($def, parent: null, seg: '');
        $route2 = new Route($def, parent: null, seg: '');
        self::assertTrue($route1->isEqual($route2));
        self::assertTrue($route2->isEqual($route1));

        $rootDef = RouteFactory::createRootDef(['_' => $def])->def;
        $route3 = new Route($def, parent: new Route($rootDef, parent: null, seg: ''), seg: '_');
        self::assertFalse($route1->isEqual($route3));
        self::assertFalse($route3->isEqual($route1));
    }

    public function testEqualityWithOneNullParent(): void
    {
        $rootDef = RouteFactory::createRootDef([
            '_' => $def = new RouteDef(children: [
                '' => $subDef = new RouteDef(roles: Access::Public, isIndexed: true, isInHierarchy: true),
            ]),
        ])->def;
        $route1 = new Route($subDef, new Route($def, parent: new Route($rootDef, parent: null, seg: ''), seg: '_'), seg: '');
        $route2 = new Route($subDef, parent: null, seg: '');
        self::assertFalse($route1->isEqual($route2));
        self::assertFalse($route2->isEqual($route1));
    }

    public function testEqualityWithParams(): void
    {
        $rootDef = RouteFactory::createRootDef([
            '_' => $def = new RouteDef(
                PageParamFactory::createStaticConf(),
                params: [
                    0 => null,
                ]
            )
        ])->def;
        $route1 = new Route($def, new Route($rootDef, parent: null, seg: ''), '_');
        $route2 = new Route($def, new Route($rootDef, parent: null, seg: ''), '_');
        self::assertTrue($route1->isEqual($route2));
        self::assertTrue($route2->isEqual($route1));
    }


    /**
     * Test Paths.
     */


    public function testPathRootRoute(): void
    {
        $rootDef = RouteFactory::createRootDef()->def;
        $rootRoute = new Route($rootDef, parent: null, seg: '');
        self::assertSame('', $rootRoute->path);
    }

    public function testPathNestedRoutes(): void
    {
        $rootDef = RouteFactory::createRootDef([
            'sub' => $subDef = new RouteDef(children: [
                'sub-sub' => $subSubDef = new RouteDef(params: [
                    0 => null,
                ]),
            ]),
        ])->def;

        $root = new Route($rootDef, parent: null, seg: '');
        $subRoute = new Route($subDef, $root, 'sub');
        $subSubRoute = new Route($subSubDef, $subRoute, 'sub-sub');
        $subSubRouteWithParam = new Route($subSubDef, $subRoute, 'sub-sub', ['param']);

        self::assertEquals('', $root->path);
        self::assertEquals('/sub', $subRoute->path);
        self::assertEquals('/sub/sub-sub', $subSubRoute->path);
        self::assertEquals('/sub/sub-sub/param', $subSubRouteWithParam->path);
    }


    /**
     * Pages.
     */


    public function testEmptySegWithParams(): void
    {
        $rootRoute = RouteFactory::createRootRoute([
            '_' => $parentDef = new RouteDef(null, children: [
                '' => $def = new RouteDef(
                    PageParamFactory::createStaticConf(
                        controllerFqcn: Controller1::class,
                    ),
                    params: [
                        0 => null,
                        1 => new PageConf(
                            Controller2::class,
                            new EntTitle(UserRepo::class, 'Hey {{ name }}!'),
                        ),
                    ],
                ),
            ]),
        ]);
        self::assertEquals('', $rootRoute->path);
        self::assertEquals(null, $this->pageFactory->create($rootRoute));

        $parentRoute = new Route($parentDef, $rootRoute, '_');
        self::assertEquals('/_', $parentRoute->path);

        $routeParams0 = new Route($def, $parentRoute, '');
        $pageParams0Expected = new Page(
            null,
            '_',
            self::BASE_URL . '/_/',
            isIndexed: true,
            isPartOfHierarchy: true,
        );
        self::assertEquals('/_/', $routeParams0->path);
        self::assertEquals($pageParams0Expected, $this->pageFactory->create($routeParams0));

        $routeParams1 = new Route($def, $parentRoute, '', ['p1']);
        self::assertEquals('/_//p1', $routeParams1->path);
        self::assertNull($this->pageFactory->create($routeParams1));

        $route2Params = new Route($def, $parentRoute, seg: '', params: ['p1', UserRepo::USER_ID]);
        $pageParams2Expected = new Page(
            parent: null,
            name: 'Hey ' . UserRepo::USER_NAME . '!',
            url: self::BASE_URL . '/_//p1/' . UserRepo::USER_ID,
        );
        self::assertEquals('/_//p1/' . UserRepo::USER_ID, $route2Params->path);
        self::assertEquals($pageParams2Expected, $this->pageFactory->create($route2Params));
    }

    public function testNestedPages(): void
    {
        $seg = 'child';
        $rootDef = RouteFactory::createRootDef(
            [
                $seg => $def = new RouteDef(
                    new PageConf(Controller1::class, 'Child Page'),
                    isIndexed: false,
                    isInHierarchy: false,
                ),
            ],
            new PageConf(Controller2::class, 'Home Page'),
        )->def;

        $route = new Route(
            $def,
            new Route($rootDef, parent: null, seg: ''),
            $seg,
        );

        $rootPageExpected = new Page(
            null,
            'Home Page',
            self::BASE_URL,
            isIndexed: true,
            isPartOfHierarchy: true,
        );
        $childPageExpected = new Page(
            $rootPageExpected,
            'Child Page',
            self::BASE_URL . "/$seg",
            isIndexed: false,
            isPartOfHierarchy: false,
        );

        // Testing the parent before the sub-route as the errors would propagate.
        self::assertEquals($rootPageExpected, $this->pageFactory->create($route->parent));

        self::assertEquals($childPageExpected, $this->pageFactory->create($route));
    }
}
