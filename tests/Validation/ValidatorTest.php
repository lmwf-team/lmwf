<?php

declare(strict_types=1);

namespace LMWF\Tests\Validation;

use DomainException;
use LMWF\Constraint\Struct\AbstractModel;
use LMWF\Constraint\Struct\BoolModel;
use LMWF\Constraint\Struct\DataArrayModel;
use LMWF\Constraint\Struct\DateTimeModel;
use LMWF\Constraint\Struct\EntityModel;
use LMWF\Constraint\Struct\EnumConstraint;
use LMWF\Constraint\Struct\ForeignEntityModel;
use LMWF\Constraint\Struct\IntModel;
use LMWF\Constraint\Struct\ListModel;
use LMWF\Constraint\Struct\StringEnumModel;
use LMWF\Constraint\Struct\StringModel;
use LMWF\Tests\Mocks\StringEnum;
use LMWF\Validation\BoolValidator;
use LMWF\Validation\DateTimeValidator;
use LMWF\Validation\ArrayValidator;
use LMWF\Validation\IntValidator;
use LMWF\Validation\ListValidator;
use LMWF\Validation\StringValidator;
use LMWF\Validation\ValidatorFactory;
use LMWF\Validation\Struct\DictValueViolation;
use LMWF\Validation\Struct\ScalarValueViolation;
use LMWF\Validation\Struct\TypeViolation;
use LMWF\Validation\Struct\ValueViolation;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testNullHandlingForNonEntities(): void
    {
        self::assertInstanceOf(TypeViolation::class, new BoolValidator(new BoolModel())->validate(null));
        self::assertNull(new BoolValidator(new BoolModel(isNullable: true))->validate(null));

        self::assertInstanceOf(TypeViolation::class, new StringValidator(new StringModel())->validate(null));
        self::assertNull(new StringValidator(new StringModel(isNullable: true))->validate(null));

        self::assertInstanceOf(TypeViolation::class, new DateTimeValidator(new DateTimeModel())->validate(null));
        self::assertNull(new DateTimeValidator(new DateTimeModel(isNullable: true))->validate(null));

        self::assertInstanceOf(TypeViolation::class, new IntValidator(new IntModel())->validate(null));
        self::assertNull(new IntValidator(new IntModel(isNullable: true))->validate(null));

        self::assertInstanceOf(TypeViolation::class, new ListValidator(new ListModel(new IntModel(),))->validate(null));
        self::assertNull(new ListValidator(new ListModel(new IntModel(), isNullable: true))->validate(null));
    }

    public function testUnsupportedModel(): void
    {
        $this->expectException(DomainException::class);
        new ValidatorFactory()->create(new readonly class () extends AbstractModel {
        });
    }

    public function testStringValidator(): void
    {
        $myString = 'Hello';

        self::assertNull((new StringValidator(new StringModel()))->validate($myString));
        self::assertInstanceOf(ValueViolation::class, new StringValidator(new StringModel(7, 10))->validate($myString));

        self::assertNull((new StringValidator(new StringModel(regex: '[a-zA-Z]+')))->validate($myString));
        self::assertInstanceOf(ValueViolation::class, new StringValidator(new StringModel(regex: '[0-9]+'))->validate($myString));
    }

    public function testArrayValidator(): void
    {
        $model = new EntityModel(
            'entity',
            [
                'id' => new StringModel(),
                'age' => new IntModel(),
                'sub_entity_id' => new StringModel(),
                'sub_entity' => new ForeignEntityModel(
                    new EntityModel(
                        'entity',
                        [
                            'id' => new StringModel(),
                            'age' => new IntModel(),
                        ],
                    ),
                    'id',
                    'sub_entity_id',
                ),
                'type' => new StringEnumModel(StringEnum::cases()),
            ],
            'id',
        );


        $entity = [
            'id' => 'hello',
            'age' => 23,
            'sub_entity' => [
                'id' => 'hi',
                'age' => 24,
            ],
            'type' => StringEnum::A,
        ];
        self::assertInstanceOf(DictValueViolation::class, new ArrayValidator($model)->validate($entity));
        $entity['sub_entity_id'] = 'hi';
        self::assertNull((new ArrayValidator($model))->validate($entity));
    }

    public function testStringValidatorReturnsAllViolations(): void
    {
        $violation = new StringValidator(
            new StringModel(upperLimit: 2, regex: '^[0-9]+$', enumConstraint: new EnumConstraint(StringEnum::cases())),
        )->validate('Hello');

        self::assertCount(3, $violation instanceof ScalarValueViolation ? $violation->violations : []);
    }

    public function testNullArray(): void
    {
        $properties = ['id' => new StringModel()];

        self::assertInstanceOf(TypeViolation::class, new ArrayValidator(new DataArrayModel($properties))->validate(null));
        self::assertNull(new ArrayValidator(new DataArrayModel($properties, isNullable: true))->validate(null));
    }

    public function testNullForeignEntity(): void
    {
        $entityModel = new EntityModel('entity', ['id' => new StringModel()]);
        $factory = new ValidatorFactory();

        self::assertInstanceOf(
            TypeViolation::class,
            $factory->create(new ForeignEntityModel($entityModel, 'id', 'parent_id'))->validate(null),
        );
        $nullable = new ForeignEntityModel($entityModel, 'id', 'parent_id', isNullable: true);
        self::assertNull($factory->create($nullable)->validate(null));
        self::assertNull($factory->create($nullable)->validate(['id' => 'a']));
        self::assertNotNull($factory->create($nullable)->validate([]));
    }
}
