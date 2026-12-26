<?php

declare(strict_types=1);

namespace LMWF\Tests\PHPStan;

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
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new EnumRule();
    }
}
