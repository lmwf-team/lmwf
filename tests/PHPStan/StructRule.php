<?php

declare(strict_types=1);

namespace LMWF\Tests\PHPStan;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Checks that the classes in the `Struct` sub-namespace of a module are structs: final (or abstract, if they are the
 * base of other structs) readonly classes with only public properties. Interfaces are allowed.
 *
 * @implements Rule<InClassNode>
 */
final readonly class StructRule implements Rule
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
        if (preg_match('/^LMWF\\\\\w+\\\\Struct\\\\/', $class->getName()) !== 1 || $class->isInterface()) {
            return [];
        }

        $errors = [];
        if (!$class->isClass()) {
            $errors[] = 'must be a class or an interface';
        } else {
            if (!$class->isAbstract() && !$class->isFinalByKeyword()) {
                $errors[] = 'must be final or abstract';
            }
            // The properties of a readonly class are all readonly, and cannot be static.
            if (!$class->getNativeReflection()->isReadOnly()) {
                $errors[] = 'must be readonly';
            }
        }
        foreach ($class->getNativeReflection()->getProperties() as $property) {
            if (!$property->isPublic()) {
                $errors[] = "must only have public properties, but \${$property->getName()} is not";
            }
        }

        return array_map(
            static fn (string $error) => RuleErrorBuilder::message("Struct {$class->getDisplayName()} $error.")
                ->identifier('lmwf.struct')
                ->build(),
            $errors,
        );
    }
}
