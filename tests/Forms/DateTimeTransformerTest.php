<?php

declare(strict_types=1);

namespace LMWF\Tests\Forms;

use DateTimeImmutable;
use LMWF\Constraint\Struct\DateTimeModel;
use LMWF\Form\Struct\InvalidDateTime;
use LMWF\Form\Transformer\DateTimeTransformer;
use LMWF\Validation\DateTimeValidator;
use LMWF\Validation\Struct\TypeViolation;
use PHPUnit\Framework\TestCase;

final class DateTimeTransformerTest extends TestCase
{
    private DateTimeTransformer $transformer;

    #[\Override]
    protected function setUp(): void
    {
        $this->transformer = new DateTimeTransformer('date');
    }

    public function testValidDate(): void
    {
        self::assertEquals(
            new DateTimeImmutable('2026-12-28'),
            $this->transformer->transformSubmittedData(['date' => '2026-12-28'], []),
        );
    }

    public function testEmptyDate(): void
    {
        self::assertNull($this->transformer->transformSubmittedData(['date' => ''], []));
    }

    public function testDateThatCannotBeStoredIsInvalid(): void
    {
        foreach (['+99999 years', '-5000-01-01'] as $date) {
            self::assertEquals(
                new InvalidDateTime($date),
                $this->transformer->transformSubmittedData(['date' => $date], []),
            );
        }
    }

    public function testInvalidDateIsRefusedByValidator(): void
    {
        $value = $this->transformer->transformSubmittedData(['date' => 'not a date'], []);

        self::assertEquals(new InvalidDateTime('not a date'), $value);
        self::assertInstanceOf(TypeViolation::class, new DateTimeValidator(new DateTimeModel())->validate($value));
    }
}
