<?php

declare(strict_types=1);

namespace LMWF\Tests\Example;

/**
 * The app's settings that depend on the machine, or that must stay secret.
 */
final readonly class LocalConf
{
    /**
     * @param non-empty-string $dbDsn
     */
    public function __construct(
        public bool $isDev,
        public string $dbDsn,
        #[\SensitiveParameter]
        public string $dbPwd,
    ) {
    }
}
