<?php

declare(strict_types=1);

namespace LMWF\Http\DataStructures;

use LMWF\Http\Controller\IController;

final readonly class ErrorControllerConf
{
    /**
     * @param class-string<IController> $alreadyLoggedInFqcn,
     * @param class-string<IController> $defaultErrorFqcn,
     * @param class-string<IController> $methodNotSupportedFqcn,
     * @param class-string<IController> $notFoundFqcn,
     * @param class-string<IController> $notLoggedInFqcn,
     */
    public function __construct(
        public string $alreadyLoggedInFqcn,
        public string $defaultErrorFqcn,
        public string $methodNotSupportedFqcn,
        public string $notFoundFqcn,
        public string $notLoggedInFqcn,
    ) {
    }
}
