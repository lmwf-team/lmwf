<?php

declare(strict_types=1);

namespace LMWF\PHPStan;

/**
 * The settings of the rules, set by `lmwf` in PHPStan's configuration.
 */
final readonly class RulesConf
{
    public string $srcPath;

    /**
     * @param string $srcPath The folder that contains the source code.
     * @param class-string $exceptionCode The enum of the codes of the project's exceptions.
     */
    public function __construct(
        string $srcPath,
        public string $exceptionCode,
    ) {
        $this->srcPath = (string) realpath($srcPath);
    }

    public function isInSrc(string $filePath): bool
    {
        return str_starts_with($filePath, "$this->srcPath/");
    }
}
