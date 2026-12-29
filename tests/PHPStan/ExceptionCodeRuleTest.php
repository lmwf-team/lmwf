<?php

declare(strict_types=1);

namespace LMWF\Tests\PHPStan;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<ExceptionCodeRule>
 */
final class ExceptionCodeRuleTest extends RuleTestCase
{
    private const string DIR = __DIR__ . '/Fixture/ExceptionCode';

    public function testCodes(): void
    {
        // The fixtures are not autoloaded, but PHPStan has to find them.
        require_once self::DIR . '/codes.php';
        $error = 'The code of %s must be the value of a case of ExceptionCode.';
        $this->analyse([self::DIR . '/codes.php'], [
            [sprintf($error, 'Exception'), 31],
            [sprintf($error, 'InvalidArgumentException'), 46],
            [sprintf($error, 'InvalidArgumentException'), 47],
            [sprintf($error, 'InvalidArgumentException'), 48],
            [sprintf($error, 'InvalidArgumentException'), 49],
            [sprintf($error, 'LMWF\Fixture\ExceptionCode\ForwardsCode'), 50],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new ExceptionCodeRule(self::DIR);
    }
}
