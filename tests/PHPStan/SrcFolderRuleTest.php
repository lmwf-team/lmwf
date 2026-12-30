<?php

declare(strict_types=1);

namespace LMWF\Tests\PHPStan;

use LMWF\PHPStan\ExceptionCodeCollector;
use LMWF\PHPStan\RulesConf;
use LMWF\PHPStan\SrcFolderRule;
use LMWF\Tests\PHPStan\Fixture\ExceptionCode\Code;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<SrcFolderRule>
 */
final class SrcFolderRuleTest extends RuleTestCase
{
    private const string DIR = __DIR__ . '/Fixture/SrcFolder';
    private const string EMPTY_DIR = self::DIR . '/Invalid/empty';

    public function testSrcFolder(): void
    {
        // Git does not keep empty folders.
        if (!is_dir(self::EMPTY_DIR)) {
            mkdir(self::EMPTY_DIR);
        }
        $messages = array_map(
            static fn ($error) => $error->getMessage(),
            $this->gatherAnalyserErrors([__DIR__ . '/Fixture/ExceptionCode/codes.php']),
        );
        rmdir(self::EMPTY_DIR);

        self::assertEqualsCanonicalizing([
            self::EMPTY_DIR . ' is not a PHP file, nor a folder containing some.',
            self::DIR . '/Invalid/file.txt is not a PHP file, nor a folder containing some.',
        ], $messages);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new SrcFolderRule(new RulesConf(self::DIR, Code::class));
    }

    #[\Override]
    protected function getCollectors(): array
    {
        // The rule is only executed if there is collected data.
        return [new ExceptionCodeCollector(new RulesConf(__DIR__ . '/Fixture/ExceptionCode', Code::class))];
    }
}
