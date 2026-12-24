<?php

declare(strict_types=1);

namespace LMWF\Tests\Conf\Routing;

use LMWF\Conf\RouteDefParser;
use LMWF\Http\DataStructures\RouteDef;
use LMWF\Conf\Http\UnauthorizedAttributeConfException;
use LMWF\DataStructures\AppList;
use LMWF\DataStructures\AppPosIntArray;
use LMWF\DataStructures\AppObject;
use LMWF\DataStructures\Factory\CollectionFactory;
use LMWF\ErrorHandling\ExceptionCode;
use LMWF\Http\DataStructures\EntTitle;
use LMWF\Http\DataStructures\PageConf;
use LMWF\Http\DataStructures\RootRouteDef;
use LMWF\Http\Routing\Route;
use LMWF\Tests\Factory\PageParamFactory;
use LMWF\Tests\Mocks\Controller1;
use LMWF\Tests\Mocks\Controller3;
use LMWF\Tests\Mocks\OkController;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;
use LMWF\Tests\Mocks\MockController;
use LMWF\Tests\Mocks\Controller2;
use LMWF\Tests\Mocks\UserRepo;

final class RouteDefParserTest extends TestCase
{
    // @todo test either it’s page or it's params
    public function testParsingValidConf(): void
    {
        $expectedDef = new RootRouteDef(
            ['ADMIN', 'VISITOR'],
            isIndexed: true,
            isInHierarchy: true,
            page: new PageConf(Controller1::class, 'Home'),
            children: [
                'profile' => new RouteDef(
                    noParamConf: null,
                    params: [
                        0 => new PageConf(Controller2::class, new EntTitle(UserRepo::class, 'Hi {{ name }}')),
                    ],
                    isIndexed: false,
                    isInHierarchy: true,
                ),
                'admin' => new RouteDef(
                    roles: ['ADMIN'],
                    isIndexed: false,
                    isInHierarchy: false,
                    children: [
                        'logout' => new RouteDef(new PageConf(Controller3::class, 'Logout')),
                    ],
                ),
            ],
        );

        $actualRouteDef = $this->parseArray([
            'page' => [
                0 => [
                    'title' => 'Home',
                    'fqcn' => Controller1::class,
                ]
            ],
            'roles' => ['ADMIN', 'VISITOR'],
            'routes' => [
                'profile' => [
                    'indexed' => false,
                    'inHierarchy' => true,
                    'page' => [
                        0 => null,
                        1 => [
                            'title' => 'Hi {{ name }}',
                            'fqcn' => Controller2::class,
                            'repoFqcn' => UserRepo::class
                        ]
                    ]
                ],
                'admin' => [
                    'indexed' => false,
                    'inHierarchy' => false,
                    'roles' => ['ADMIN'],
                    'routes' => [
                        'logout' => [
                            'page' => [
                                [
                                    'title' => 'Logout',
                                    'fqcn' => Controller3::class,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        self::assertEquals($expectedDef, $actualRouteDef);
    }

    public function testAddingRoles(): void
    {
        $this->expectExceptionCode(ExceptionCode::HTTP_DATASTRUCTURES_ROOTROUTEDEF_CHILD_LESS_RESTRICTIVE_THAN_PARENT->value);
        $this->parseArray([
            'roles' => ['ADMIN'],
            'routes' => [
                '_' => [
                    'roles' => ['ADMIN', 'VISITOR'],
                ],
            ],
        ]);
    }

    public function testEmptyRolesUnderRestrictedRoute(): void
    {
        $this->expectExceptionCode(ExceptionCode::HTTP_DATASTRUCTURES_ROOTROUTEDEF_CHILD_LESS_RESTRICTIVE_THAN_PARENT->value);
        $this->parseArray([
            'roles' => ['ADMIN'],
            'routes' => [
                '_' => [
                    'roles' => [],
                ],
            ],
        ]);
    }

    public function testRootWithParams(): void
    {
        $this->expectExceptionCode(ExceptionCode::HTTP_ROUTING_ROUTE_ROOT_ROUTE_ACCEPTS_PARAMS->value);
        $this->parseArray([
            'roles' => [],
            'page' => [null, null],
        ]);
    }

    public function testUndefinedProperty(): void
    {
        $this->expectException(UnauthorizedAttributeConfException::class);
        $this->parseArray([
            'extra' => true,
        ]);
    }

    public function testInvalidDefData(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->parseArray([
            'roles' => [],
            'routes' => [
                '_' => [],
                '__' => 0,
            ],
        ]);
    }

    public function testUndefinedProperty2(): void
    {
        $this->expectException(UnauthorizedAttributeConfException::class);
        $this->parseArray([
            'roles' => [],
            'routes' => [
                '_' => [
                    'extra' => true
                ],
            ],
        ]);
    }

    /**
     * @param array<mixed> $defData
     */
    private function parseArray(array $defData): RootRouteDef
    {
        return new RouteDefParser()->parse(CollectionFactory::createDeepAppObject($defData));
    }
}
