<?php

declare(strict_types=1);

namespace LMWF;

/**
 * Settings of the Kernel.
 */
final readonly class KernelConf
{
    /**
     * @param bool $isDev If false, the dependency injection container is
     * compiled to make it faster.
     * @param non-empty-string $cacheDirPath The absolute path to the folder
     * where the compiled container is stored, without trailing slash. It is not
     * updated automatically: empty this folder each time the app is deployed.
     */
    public function __construct(
        public bool $isDev,
        public string $cacheDirPath,
    ) {
    }
}
