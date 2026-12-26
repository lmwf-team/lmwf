<?php

declare(strict_types=1);

namespace LMWF\Tests\Constraint\Struct;

use LMWF\Constraint\Struct\EntityModel;
use LMWF\Constraint\Struct\ForeignEntityModel;
use LMWF\Constraint\Struct\IntModel;
use LMWF\Constraint\Struct\StringEnumModel;
use LMWF\Constraint\Struct\StringModel;
use InvalidArgumentException;
use LMWF\ErrorHandling\Enum\ExceptionCode;
use LMWF\Tests\Mocks\IntEnum;
use PHPUnit\Framework\TestCase;

final class ModelTest extends TestCase
{
    public function testStringEnumModelWithStringList(): void
    {
        $this->expectExceptionCode(ExceptionCode::CONSTRAINT_STRUCT_STRINGENUMMODEL_BAD_CASE->value);
        new StringEnumModel(['string']);
    }

    public function testStringEnumModelWithIntEnum(): void
    {
        $this->expectExceptionCode(ExceptionCode::CONSTRAINT_STRUCT_STRINGENUMMODEL_BAD_CASE->value);
        new StringEnumModel(IntEnum::cases());
    }

    public function testEntityMethods(): void
    {
        $model = new EntityModel(
            'model',
            [
                'id' => new StringModel(),
                'name' => new StringModel(),
                'age' => new IntModel(),
            ],
        );
        $model = $model->prune(['id', 'name']);
        self::assertEquals(2, count($model->properties));
    }

    public function testEntityReferringToItself(): void
    {
        $original = new EntityModel('person', ['id' => new StringModel()]);
        $model = $original->addItselfAsProperty('parent', 'id', 'parent_id', isNullable: true);

        self::assertSame(['id', 'parent'], array_keys($model->properties));
        self::assertInstanceOf(ForeignEntityModel::class, $model->properties['parent']);
        self::assertSame($model, $model->properties['parent']->entityModel);
        self::assertTrue($model->properties['parent']->isNullable);
        self::assertSame(['id'], array_keys($original->properties));
    }

    public function testEntityWithoutItsIdProperty(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new EntityModel('person', ['name' => new StringModel()]);
    }
}
