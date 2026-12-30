<?php

declare(strict_types=1);

namespace LMWF\Tests\PHPStan;

use LMWF\PHPStan\EnumRule;
use LMWF\PHPStan\RulesConf;
use LMWF\Tests\PHPStan\Fixture\ExceptionCode\Code;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<EnumRule>
 */
final class EnumRuleTest extends RuleTestCase
{
    public function testEnums(): void
    {
        // The fixtures are not autoloaded, but PHPStan has to find them.
        require_once __DIR__ . '/Fixture/enums.php';
        $this->analyse([__DIR__ . '/Fixture/enums.php'], [
            ['LMWF\Fixture\Enum\NotAnEnum is in an Enum namespace, but is not an enum.', 15],
            ['LMWF\Fixture\Enum\AnInterface is in an Enum namespace, but is not an enum.', 19],
            ['LMWF\Fixture\Enum\Sub\InSubNamespace is in an Enum namespace, but is not an enum.', 25],
            ['LMWF\Fixture\Enumeration\EnumElsewhere is an enum, but is not in an Enum namespace.', 35],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new EnumRule(new RulesConf(__DIR__ . '/Fixture', Code::class));
    }
}
