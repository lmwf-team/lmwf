<?php

declare(strict_types=1);

namespace LMWF\Tests\Forms;

use LMWF\Constraint\Struct\IntModel;
use LMWF\Form\Struct\InvalidInt;
use LMWF\Form\Transformer\IntTransformer;
use LMWF\Validation\IntValidator;
use LMWF\Validation\Struct\TypeViolation;
use PHPUnit\Framework\TestCase;

final class IntTransformerTest extends TestCase
{
    public function testValidIntegers(): void
    {
        foreach (['0' => 0, '12' => 12, '-3' => -3, '007' => 7, ' 5 ' => 5] as $submitted => $expected) {
            self::assertSame(
                $expected,
                new IntTransformer('int')->transformSubmittedData(['int' => (string) $submitted], []),
            );
        }
    }

    public function testInvalidIntegersAreRefusedByValidator(): void
    {
        foreach (['abc', '12abc', '12.7', '1e1000', '99999999999999999999'] as $submitted) {
            $value = new IntTransformer('int')->transformSubmittedData(['int' => $submitted], []);

            self::assertEquals(new InvalidInt($submitted), $value);
            self::assertInstanceOf(TypeViolation::class, new IntValidator(new IntModel())->validate($value));
        }
    }
}
