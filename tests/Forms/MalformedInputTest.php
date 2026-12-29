<?php

declare(strict_types=1);

namespace LMWF\Tests\Forms;

use LMWF\Constraint\Struct\StringEnumModel;
use LMWF\Form\Enum\FormIssueCode;
use LMWF\Form\Struct\FormIssue;
use LMWF\Form\Transformer\CheckboxTransformer;
use LMWF\Form\Transformer\DateTimeTransformer;
use LMWF\Form\Transformer\IFormTransformer;
use LMWF\Form\Transformer\IntTransformer;
use LMWF\Form\Transformer\StringEnumTransformer;
use LMWF\Form\Transformer\StringTransformer;
use LMWF\Tests\Mocks\StringEnum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MalformedInputTest extends TestCase
{
    /**
     * @return array<string, array{IFormTransformer}>
     */
    public static function textTransformers(): array
    {
        return [
            'date' => [new DateTimeTransformer('field')],
            'enum' => [new StringEnumTransformer(new StringEnumModel(StringEnum::cases()), 'field')],
            'int' => [new IntTransformer('field')],
            'string' => [new StringTransformer('field')],
        ];
    }

    #[DataProvider('textTransformers')]
    public function testMissingOrNonTextInput(IFormTransformer $transformer): void
    {
        $issue = new FormIssue(FormIssueCode::MalformedInput, 'field');

        self::assertEquals($issue, $transformer->transformSubmittedData([], []));
        self::assertEquals($issue, $transformer->transformSubmittedData(['field' => ['array']], []));
        self::assertEquals($issue, $transformer->transformSubmittedData(['field' => "\xff"], []));
    }

    #[DataProvider('textTransformers')]
    public function testEmptyInput(IFormTransformer $transformer): void
    {
        self::assertNull($transformer->transformSubmittedData(['field' => ''], []));
    }

    public function testCheckbox(): void
    {
        $transformer = new CheckboxTransformer('field');

        self::assertFalse($transformer->transformSubmittedData([], []));
        self::assertTrue($transformer->transformSubmittedData(['field' => 'on'], []));
        self::assertEquals(
            new FormIssue(FormIssueCode::MalformedInput, 'field'),
            $transformer->transformSubmittedData(['field' => 'other'], []),
        );
    }
}
