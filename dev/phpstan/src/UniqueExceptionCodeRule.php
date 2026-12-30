<?php

declare(strict_types=1);

namespace LMWF\PHPStan;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Checks that each case of the enum of exception codes is used exactly once, so that a code is enough to find the line that threw
 * the exception.
 *
 * @implements Rule<CollectedDataNode>
 */
final readonly class UniqueExceptionCodeRule implements Rule
{
    public function __construct(
        private RulesConf $conf,
        private ReflectionProvider $reflectionProvider,
    ) {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];
        $firstUses = [];
        foreach ($node->get(ExceptionCodeCollector::class) as $file => $uses) {
            foreach ($uses as [$case, $line]) {
                if (key_exists($case, $firstUses)) {
                    $errors[] = RuleErrorBuilder::message("The exception code $case is already used in {$firstUses[$case]}.")
                        ->identifier('lmwf.exceptionCodeNotUnique')
                        ->file($file)
                        ->line($line)
                        ->build();
                } else {
                    $firstUses[$case] = basename($file) . ":$line";
                }
            }
        }

        // The other files could use the missing cases.
        if ($node->isOnlyFilesAnalysis()) {
            return $errors;
        }
        $enum = $this->reflectionProvider->getClass($this->conf->exceptionCode);
        foreach (array_keys($enum->getEnumCases()) as $case) {
            if (!key_exists($case, $firstUses)) {
                $errors[] = RuleErrorBuilder::message("The exception code $case is never used.")
                    ->identifier('lmwf.exceptionCodeUnused')
                    ->file((string) $enum->getFileName())
                    ->line(1)
                    ->build();
            }
        }
        return $errors;
    }
}
