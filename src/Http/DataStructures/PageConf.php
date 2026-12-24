<?php

declare(strict_types=1);

namespace LMWF\Http\DataStructures;

use LMWF\Http\Controller\IRoutedController;

/**
 * The page served by a route: the controller generating it, and its title.
 */
final readonly class PageConf
{
    /**
     * @param class-string<IRoutedController> $controllerFqcn
     */
    public function __construct(
        public string $controllerFqcn,
        public string|EntTitle $title,
    ) {
    }
}
