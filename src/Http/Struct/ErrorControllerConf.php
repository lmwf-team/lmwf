<?php

declare(strict_types=1);

namespace LMWF\Http\Struct;

use Closure;
use LMWF\Http\Controller\IController;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * The controllers generating the error pages. Each one is either the name of a
 * class, instantiated by the container, or a function. A function only has to
 * declare the parameters it needs.
 *
 * @phpstan-type errorcontroller class-string<IController>|(Closure(ContainerInterface, ServerRequestInterface): ResponseInterface)
 */
final readonly class ErrorControllerConf
{
    /**
     * @param errorcontroller $alreadyLoggedIn
     * @param errorcontroller $defaultError
     * @param errorcontroller $methodNotSupported
     * @param errorcontroller $notFound
     * @param errorcontroller $notLoggedIn
     * @param ?errorcontroller $malformedForm By default, $defaultError.
     * @param ?errorcontroller $wrongCsrf By default, $defaultError.
     */
    public function __construct(
        public string|Closure $alreadyLoggedIn,
        public string|Closure $defaultError,
        public string|Closure $methodNotSupported,
        public string|Closure $notFound,
        public string|Closure $notLoggedIn,
        public null|string|Closure $malformedForm = null,
        public null|string|Closure $wrongCsrf = null,
    ) {
    }
}
