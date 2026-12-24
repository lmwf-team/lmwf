<?php

declare(strict_types=1);

namespace LMWF\Tests\Factory;

use LMWF\Http\Controller\IRoutedController;
use LMWF\Http\DataStructures\PageConf;
use LMWF\Tests\Mocks\UnderscoreController;

/**
 * @todo To rename
 */
final readonly class PageParamFactory
{
    /**
     * @param class-string<IRoutedController> $controllerFqcn
     */
    public static function createStaticConf(
        string $controllerFqcn = UnderscoreController::class,
        string $title = '_',
    ): PageConf {
        return new PageConf($controllerFqcn, $title);
    }
}
