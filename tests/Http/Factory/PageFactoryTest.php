<?php

declare(strict_types=1);

namespace LMWF\Tests\Http\Factory;

use LMWF\DataStructures\Page;
use LMWF\Http\DataStructures\EntTitle;
use LMWF\Http\DataStructures\PageConf;
use LMWF\Http\DataStructures\RouteDef;
use LMWF\Http\Factory\PageFactory;
use LMWF\Http\Routing\EntPageTitleFormatter;
use LMWF\Http\Routing\Route;
use LMWF\Tests\Factory\HttpConfFactory;
use LMWF\Tests\Factory\RouteFactory;
use LMWF\Tests\Mocks\ContainerMock;
use LMWF\Tests\Mocks\UnderscoreController;
use LMWF\Tests\Mocks\UserRepo;
use PHPUnit\Framework\TestCase;

final class PageFactoryTest extends TestCase
{
    const string BASE_URL = 'http://localhost';

    private PageFactory $factory;

    #[\Override]
    public function setUp(): void
    {
        $this->factory = new PageFactory(new EntPageTitleFormatter(new ContainerMock([
            UserRepo::class => new UserRepo(),
        ])), HttpConfFactory::create(self::BASE_URL));
    }

    public function testCreation(): void
    {
        $expectedFormattedStrings = [
            '{{ name }}' => UserRepo::USER_NAME,
            '{{ id }}' => UserRepo::USER_ID,
            '{{ a }}' => UserRepo::USER_A,
        ];
        foreach ($expectedFormattedStrings as $format => $output) {
            $entConf = new PageConf(
                UnderscoreController::class,
                new EntTitle(UserRepo::class, $format),
            );
            $rootRoute = RouteFactory::createRootRoute([
                '_' => $def = new RouteDef(null, [$entConf]),
            ]);
            $expectedPage = new Page(
                null,
                $output,
                self::BASE_URL . '/_/' . UserRepo::USER_ID,
                isIndexed: true,
                isPartOfHierarchy: true,
            );

            self::assertEquals($expectedPage, $this->factory->create(new Route(
                $def,
                parent: $rootRoute,
                seg: '_',
                params: [UserRepo::USER_ID],
            )));
        }
    }

    public function testWithWildCard(): void
    {
        $entConf = new PageConf(
            UnderscoreController::class,
            new EntTitle(UserRepo::class, '{{ name }}'),
        );
        $rootRoute = RouteFactory::createRootRoute([
            '_' => $parentDef = new RouteDef(children: [
                '*' => $def = new RouteDef($entConf),
            ]),
        ]);
        $parentRoute = new Route($parentDef, $rootRoute, '_');

        $expectedPage = new Page(
            null,
            UserRepo::USER_NAME,
            self::BASE_URL . '/_/' . UserRepo::USER_ID,
            isIndexed: true,
            isPartOfHierarchy: true,
        );
        self::assertEquals($expectedPage, $this->factory->create(new Route(
            $def,
            parent: $parentRoute,
            seg: UserRepo::USER_ID,
        )));
    }
}
