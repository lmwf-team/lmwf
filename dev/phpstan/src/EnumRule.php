<?php

declare(strict_types=1);

namespace LMWF\PHPStan;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Checks that all the enums of the source folder are in an `Enum` namespace, and that it contains nothing else.
 *
 * @implements Rule<InClassNode>
 */
final readonly class EnumRule implements Rule
{
    public function __construct(
        private RulesConf $conf,
    ) {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        $isInEnumNamespace = str_contains($class->getName(), '\\Enum\\');
        if (!$this->conf->isInSrc($scope->getFile()) || $isInEnumNamespace === $class->isEnum()) {
            return [];
        }

        return [
            RuleErrorBuilder::message($class->isEnum()
                ? "{$class->getDisplayName()} is an enum, but is not in an Enum namespace."
                : "{$class->getDisplayName()} is in an Enum namespace, but is not an enum.")
                ->identifier('lmwf.enum')
                ->build(),
        ];
    }
}
