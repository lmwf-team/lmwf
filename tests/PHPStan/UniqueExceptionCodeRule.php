<?php

declare(strict_types=1);

namespace LMWF\Tests\PHPStan;

use LMWF\ErrorHandling\Enum\ExceptionCode;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Checks that each case of `ExceptionCode` is used exactly once, so that a code is enough to find the line that threw
 * the exception.
 *
 * @implements Rule<CollectedDataNode>
 */
final readonly class UniqueExceptionCodeRule implements Rule
{
    private const string ENUM_PATH = __DIR__ . '/../../src/ErrorHandling/Enum/ExceptionCode.php';

    /**
     * @param ?list<string> $cases The cases that must be used. By default, all of them.
     */
    public function __construct(
        private ?array $cases = null,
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
                    $errors[] = RuleErrorBuilder::message("ExceptionCode::$case is already used in {$firstUses[$case]}.")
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
        foreach ($this->cases ?? array_column(ExceptionCode::cases(), 'name') as $case) {
            if (!key_exists($case, $firstUses)) {
                $errors[] = RuleErrorBuilder::message("ExceptionCode::$case is never used.")
                    ->identifier('lmwf.exceptionCodeUnused')
                    ->file((string) realpath(self::ENUM_PATH))
                    ->line(1)
                    ->build();
            }
        }
        return $errors;
    }
}
