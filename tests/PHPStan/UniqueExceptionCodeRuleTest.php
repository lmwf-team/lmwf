<?php

declare(strict_types=1);

namespace LMWF\Tests\PHPStan;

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
            ['ExceptionCode::DATASTRUCTURES_PAGE_PARENT_MUST_BE_IN_HIERARCHY is never used.', 1],
            ['ExceptionCode::DATASTRUCTURES_SLUG_INVALID is already used in codes.php:15.', 40],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new UniqueExceptionCodeRule([
            'DATASTRUCTURES_KEYNAME_EMPTY',
            'DATASTRUCTURES_PAGE_PARENT_MUST_BE_IN_HIERARCHY',
            'DATASTRUCTURES_SLUG_INVALID',
        ]);
    }

    #[\Override]
    protected function getCollectors(): array
    {
        return [new ExceptionCodeCollector(self::DIR)];
    }
}
