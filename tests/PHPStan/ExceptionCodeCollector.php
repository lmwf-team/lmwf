<?php

declare(strict_types=1);

namespace LMWF\Tests\PHPStan;

use LMWF\ErrorHandling\Enum\ExceptionCode;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;

/**
 * Collects the uses of the cases of `ExceptionCode` in a folder (by default, `src`), for `UniqueExceptionCodeRule`.
 *
 * @implements Collector<ClassConstFetch, array{string, int}>
 */
final readonly class ExceptionCodeCollector implements Collector
{
    public function __construct(
        private string $dirPath = __DIR__ . '/../../src',
    ) {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return ClassConstFetch::class;
    }

    /**
     * @return ?array{string, int} The name of the case, and the line.
     */
    #[\Override]
    public function processNode(Node $node, Scope $scope): ?array
    {
        if (
            !str_starts_with($scope->getFile(), realpath($this->dirPath) . '/')
            || !$node->class instanceof Node\Name
            || ExceptionCode::class !== $node->class->toString()
            || !$node->name instanceof Node\Identifier
        ) {
            return null;
        }
        return [$node->name->toString(), $node->getStartLine()];
    }
}
