<?php

declare(strict_types=1);

namespace LMWF\Tests\PHPStan;

use LMWF\ErrorHandling\Enum\ExceptionCode;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Throwable;

/**
 * Checks that each exception created in a folder (by default, `src`) has a code that is a case of `ExceptionCode`. An
 * exception class can also set the code itself, by giving it to its parent's constructor.
 *
 * @implements Rule<Expr\CallLike>
 */
final readonly class ExceptionCodeRule implements Rule
{
    public function __construct(
        private string $dirPath = __DIR__ . '/../../src',
    ) {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return Expr\CallLike::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (!str_starts_with($scope->getFile(), realpath($this->dirPath) . '/')) {
            return [];
        }

        $isParentCall = $this->isParentConstructorCall($node);
        if ($isParentCall) {
            $class = $scope->getClassReflection()?->getParentClass();
        } elseif ($node instanceof Expr\New_) {
            $class = $scope->getType($node)->getObjectClassReflections()[0] ?? null;
        } else {
            return [];
        }
        if (null === $class || !$class->is(Throwable::class)) {
            return [];
        }

        $codePos = $this->getCodePosition($class);
        // Without such a parameter, the class sets the code itself.
        if (null === $codePos) {
            return [];
        }
        $code = $this->getArg($node, $codePos);
        if ($this->isExceptionCode($code) || ($isParentCall && $code instanceof Expr\Variable && 'code' === $code->name)) {
            return [];
        }
        return [
            RuleErrorBuilder::message("The code of {$class->getDisplayName()} must be the value of a case of ExceptionCode.")
                ->identifier('lmwf.exceptionCode')
                ->build(),
        ];
    }

    private function isParentConstructorCall(Expr\CallLike $node): bool
    {
        return $node instanceof Expr\StaticCall
            && $node->class instanceof Node\Name
            && 'parent' === $node->class->toLowerString()
            && $node->name instanceof Node\Identifier
            && '__construct' === $node->name->toLowerString();
    }

    private function getCodePosition(ClassReflection $class): ?int
    {
        foreach ($class->getConstructor()->getVariants()[0]->getParameters() as $i => $param) {
            if ('code' === $param->getName()) {
                return $i;
            }
        }
        return null;
    }

    private function getArg(Expr\CallLike $node, int $pos): ?Expr
    {
        foreach ($node->getArgs() as $i => $arg) {
            if (null === $arg->name ? $i === $pos : 'code' === $arg->name->toString()) {
                return $arg->value;
            }
        }
        return null;
    }

    private function isExceptionCode(?Expr $expr): bool
    {
        return $expr instanceof Expr\PropertyFetch
            && $expr->name instanceof Node\Identifier
            && 'value' === $expr->name->toString()
            && $expr->var instanceof Expr\ClassConstFetch
            && $expr->var->class instanceof Node\Name
            && ExceptionCode::class === $expr->var->class->toString();
    }
}
