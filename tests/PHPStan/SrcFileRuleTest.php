<?php

declare(strict_types=1);

namespace LMWF\Tests\PHPStan;

use LMWF\PHPStan\SrcFileRule;
use LMWF\PHPStan\RulesConf;
use LMWF\Tests\PHPStan\Fixture\ExceptionCode\Code;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<SrcFileRule>
 */
final class SrcFileRuleTest extends RuleTestCase
{
    private const string DIR = __DIR__ . '/Fixture/SrcFile';

    public function testValidFiles(): void
    {
        $this->analyse([
            self::DIR . '/valid_class.php',
            self::DIR . '/valid_enum.php',
            self::DIR . '/valid_interface.php',
        ], []);
    }

    public function testInvalidFiles(): void
    {
        $error = 'A file in src must contain one class, interface or enum, and nothing else.';
        $this->analyse([self::DIR . '/empty.php'], [[$error, 1]]);
        $this->analyse([self::DIR . '/executed_code.php'], [[$error, 11]]);
        $this->analyse([self::DIR . '/function_only.php'], [[$error, 7]]);
        $this->analyse([self::DIR . '/returned_array.php'], [[$error, 5]]);
        $this->analyse([self::DIR . '/trait_only.php'], [[$error, 7]]);
        $this->analyse([self::DIR . '/two_classes.php'], [[$error, 11]]);
    }

    public function testOtherFoldersAreIgnored(): void
    {
        $this->analyse([__DIR__ . '/Fixture/enums.php'], []);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new SrcFileRule(new RulesConf(self::DIR, Code::class));
    }
}
