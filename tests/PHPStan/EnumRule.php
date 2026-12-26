<?php

declare(strict_types=1);

namespace LMWF\Tests\PHPStan;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Checks that the `Enum` sub-namespace of a module only contains enums.
 *
 * @implements Rule<InClassNode>
 */
final readonly class EnumRule implements Rule
{
    #[\Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        if (preg_match('/^LMWF\\\\\w+\\\\Enum\\\\/', $class->getName()) !== 1 || $class->isEnum()) {
            return [];
        }

        return [
            RuleErrorBuilder::message("{$class->getDisplayName()} is in an Enum namespace, but is not an enum.")
                ->identifier('lmwf.enum')
                ->build(),
        ];
    }
}
