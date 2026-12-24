<?php

declare(strict_types=1);

namespace LMWF\Http\DataStructures;

use Closure;
use LMWF\Http\Controller\IRoutedController;
use LMWF\Http\Controller\Issue\ControllerIssue;
use LMWF\Http\Routing\Route;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * The page served by a route: the controller generating it, and its title.
 *
 * @phpstan-type controllerfunction Closure(ContainerInterface, Route, ServerRequestInterface): (ResponseInterface|ControllerIssue)
 */
final readonly class PageConf
{
    /**
     * @param class-string<IRoutedController>|controllerfunction $controller
     * Either the name of a class, instantiated by the container, or a function.
     * A function only has to declare the parameters it needs.
     */
    public function __construct(
        public string|Closure $controller,
        public string|EntTitle $title,
    ) {
    }
}
