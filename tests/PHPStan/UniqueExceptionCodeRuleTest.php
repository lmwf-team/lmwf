<?php

declare(strict_types=1);

namespace LMWF\Tests\PHPStan;

use LMWF\PHPStan\ExceptionCodeCollector;
use LMWF\PHPStan\RulesConf;
use LMWF\PHPStan\UniqueExceptionCodeRule;
use LMWF\Tests\PHPStan\Fixture\ExceptionCode\Code;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<UniqueExceptionCodeRule>
 */
final class UniqueExceptionCodeRuleTest extends RuleTestCase
{
    private const string DIR = __DIR__ . '/Fixture/ExceptionCode';

    public function testCodeUsedTwiceAndCodeNeverUsed(): void
    {
        $this->analyse([self::DIR . '/codes.php'], [
            ['The exception code NeverUsed is never used.', 1],
            ['The exception code UsedTwice is already used in codes.php:15.', 40],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new UniqueExceptionCodeRule($this->createConf(), self::createReflectionProvider());
    }

    #[\Override]
    protected function getCollectors(): array
    {
        return [new ExceptionCodeCollector($this->createConf())];
    }

    private function createConf(): RulesConf
    {
        return new RulesConf(self::DIR, Code::class);
    }
}
