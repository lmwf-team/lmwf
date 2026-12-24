<?php

declare(strict_types=1);

namespace LMWF\Tests\Factory;

use LMWF\Conf\ErrorControllerConf;
use LMWF\Http\DataStructures\HttpConf;
use LMWF\Tests\Mocks\RandomErrorController;

final readonly class HttpConfFactory
{
    public static function create(string $baseUrl): HttpConf
    {
        return new HttpConf(
            $baseUrl,
            RouteFactory::createRootDef(),
            handleExceptions: true,
            csp: [],
            errorControllers: new ErrorControllerConf(
                RandomErrorController::class,
                RandomErrorController::class,
                RandomErrorController::class,
                RandomErrorController::class,
                RandomErrorController::class,
            ),
        );
    }
}
