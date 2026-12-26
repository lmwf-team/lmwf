<?php

declare(strict_types=1);

namespace LMWF\Tests\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Stmt;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Checks that each PHP file of a folder (by default, `src`) contains a class, an interface or an enum, and nothing else.
 *
 * @implements Rule<FileNode>
 */
final readonly class SrcFileRule implements Rule
{
    public function __construct(
        private string $dirPath = __DIR__ . '/../../src',
    ) {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return FileNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (!str_starts_with($scope->getFile(), realpath($this->dirPath) . '/')) {
            return [];
        }

        $isDeclarationFound = false;
        foreach ($this->getStatements($node->getNodes()) as $stmt) {
            $isDeclaration = $stmt instanceof Stmt\Class_
                || $stmt instanceof Stmt\Interface_
                || $stmt instanceof Stmt\Enum_;
            if (!$isDeclaration || $isDeclarationFound) {
                return $this->createError($stmt->getStartLine());
            }
            $isDeclarationFound = true;
        }

        return $isDeclarationFound ? [] : $this->createError(1);
    }

    /**
     * @param array<Node> $nodes
     * @return list<Node> The statements of a file, including those in its namespace, except declare and use.
     */
    private function getStatements(array $nodes): array
    {
        $statements = [];
        foreach ($nodes as $node) {
            if ($node instanceof Stmt\Namespace_) {
                $statements = [...$statements, ...$this->getStatements($node->stmts)];
            } elseif (
                !$node instanceof Stmt\Declare_
                && !$node instanceof Stmt\Use_
                && !$node instanceof Stmt\GroupUse
                && !$node instanceof Stmt\Nop
            ) {
                $statements[] = $node;
            }
        }
        return $statements;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function createError(int $line): array
    {
        return [
            RuleErrorBuilder::message('A file in src must contain one class, interface or enum, and nothing else.')
                ->identifier('lmwf.srcFile')
                ->line($line)
                ->build(),
        ];
    }
}
