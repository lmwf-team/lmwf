<?php

declare(strict_types=1);

namespace LMWF\Http\DataStructures;

use InvalidArgumentException;
use LMWF\ErrorHandling\ExceptionCode;
use LMWF\Http\Security\IRoleProvider;

final class HttpConf
{
    const string NONCE_SPECIFIER = '{NONCE}';

    /**
     * @param string $baseUrl The URL to the app's home, without trailing slash.
     * @param array<string, list<string>> $csp
     * @param class-string<IRoleProvider> $roleProviderFqcn
     */
    public function __construct(
        public readonly string $baseUrl,
        public readonly RootRouteDef $rootRoute,
        public readonly array $csp,
        public readonly ErrorControllerConf $errorControllers,
        public readonly string $roleProviderFqcn,
    ) {
        if (str_ends_with($baseUrl, '/')) {
            throw new InvalidArgumentException(
                "The base URL '$baseUrl' must not have a trailing slash.",
                ExceptionCode::HTTP_DATASTRUCTURES_HTTPCONF_BASE_URL_MUST_NOT_HAVE_TRAILING_SLASH->value,
            );
        }
    }
}
