<?php

declare(strict_types=1);

namespace LMWF\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;

/**
 * Collects the uses of the exception codes in the source folder, for `UniqueExceptionCodeRule`.
 *
 * @implements Collector<ClassConstFetch, array{string, int}>
 */
final readonly class ExceptionCodeCollector implements Collector
{
    public function __construct(
        private RulesConf $conf,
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
            !$this->conf->isInSrc($scope->getFile())
            || !$node->class instanceof Node\Name
            || $this->conf->exceptionCode !== $node->class->toString()
            || !$node->name instanceof Node\Identifier
        ) {
            return null;
        }
        return [$node->name->toString(), $node->getStartLine()];
    }
}
