<?php

declare(strict_types=1);

namespace LMWF\Tests\PHPStan;

use LMWF\PHPStan\StructRule;
use LMWF\PHPStan\RulesConf;
use LMWF\Tests\PHPStan\Fixture\ExceptionCode\Code;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<StructRule>
 */
final class StructRuleTest extends RuleTestCase
{
    public function testStructs(): void
    {
        // The fixtures are not autoloaded, but PHPStan has to find them.
        require_once __DIR__ . '/Fixture/structs.php';
        $this->analyse([__DIR__ . '/Fixture/structs.php'], [
            ['Struct LMWF\Fixture\Struct\NotReadonly must be readonly.', 23],
            ['Struct LMWF\Fixture\Struct\NotFinal must be final or abstract.', 28],
            ['Struct LMWF\Fixture\Struct\PrivateProperty must only have public properties, but $b is not.', 32],
            ['Struct LMWF\Fixture\Struct\ProtectedProperty must only have public properties, but $a is not.', 39],
            ['Struct LMWF\Fixture\Struct\InheritedProtectedProperty must only have public properties, but $a is not.', 46],
            ['Struct LMWF\Fixture\Struct\NotAClass must be a class or an interface.', 50],
            ['Struct LMWF\Fixture\Struct\Sub\InSubNamespace must be final or abstract.', 56],
            ['Struct LMWF\Fixture\Struct\Sub\InSubNamespace must be readonly.', 56],
        ]);
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new StructRule(new RulesConf(__DIR__ . '/Fixture', Code::class));
    }
}
