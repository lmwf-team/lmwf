<?php

declare(strict_types=1);

namespace LMWF\Tests\Database;

use DateTimeImmutable;
use LMWF\Database\DbEntityManager;
use LMWF\Database\Exceptions\InvalidDbDataException;
use LMWF\Database\Exceptions\NullDbDataNotAllowedException;
use LMWF\DataStructures\Factory\CollectionFactory;
use LMWF\Constraint\Struct\BoolModel;
use LMWF\Constraint\Struct\DateTimeModel;
use LMWF\Constraint\Struct\EntityModel;
use LMWF\Constraint\Struct\ForeignEntityModel;
use LMWF\Constraint\Struct\IntModel;
use LMWF\Constraint\Struct\EntityListModel;
use LMWF\Constraint\Struct\ListModel;
use LMWF\Constraint\Struct\StringEnumModel;
use LMWF\Constraint\Struct\StringModel;
use LMWF\Constraint\Struct\EnumConstraint;
use LMWF\Tests\Mocks\StringEnum;
use PHPUnit\Framework\TestCase;
use TypeError;

final class DbEntityManagerTest extends TestCase
{
    private DbEntityManager $em;

    #[\Override]
    public function setUp(): void
    {
        $this->em = new DbEntityManager();
    }

    public function testScalarTypes(): void
    {
        self::assertTrue($this->em->convertDbScalar(1, new BoolModel()));
        self::assertFalse($this->em->convertDbScalar(0, new BoolModel()));
        self::assertNull($this->em->convertDbScalar(null, new BoolModel(isNullable: true)));

        self::assertEquals(47, $this->em->convertDbScalar(47, new IntModel()));

        $date = '2024-07-13';
        self::assertEquals(new DateTimeImmutable($date), $this->em->convertDbScalar($date, new DateTimeModel()));
    }

    public function testInvalidDbDataException(): void
    {
        $this->expectException(TypeError::class);
        $this->em->convertDbScalar(true, new IntModel());
    }

    public function testNullDbDataNotAllowedException(): void
    {
        $this->expectException(NullDbDataNotAllowedException::class);
        $this->em->convertDbScalar(null, new BoolModel());
    }

    public function testConversionToEntity(): void
    {
        $dbRows = [
            [
                'entity_id' => 'test',
                'entity_child_id' => 'prout',
                'child_id' => 'prout',
                'child_name' => 'Annyong',
                'child_real_name' => 'Hel-Loh',
                'child_age' => '43',
            ],
        ];

        $expectedAppObject = CollectionFactory::createDeepAppObject([
            'id' => 'test',
            'child_id' => 'prout',
            'child' => [
                'id' => 'prout',
                'name' => 'Annyong',
                'real_name' => 'Hel-Loh',
                'age' => 43,
            ],
        ]);

        $entity = new EntityModel(
            'entity',
            [
                'id' => new StringModel(),
                'child_id' => new StringModel(),
                'child' => new EntityModel(
                    'child',
                    [
                        'id' => new StringModel(),
                        'name' => new StringModel(),
                        'real_name' => new StringModel(),
                        'age' => new IntModel(),
                    ],
                )
            ],
        );

        self::assertEquals(
            $expectedAppObject,
            $this->em->convertDbRowsToAppObject($dbRows, $entity),
        );
    }

    public function testForeignEntity(): void
    {
        $dbRows = [
            [
                'category_id' => 'all-articles',
                'category_parent_id' => null,
            ],
            [
                'category_id' => 'some-specific-articles',
                'category_parent_id' => 'all-articles',
            ],
            [
                'category_id' => 'some-even-more-specific-articles',
                'category_parent_id' => 'all-articles',
            ],
            [
                'category_id' => 'all-reviews',
                'category_parent_id' => null,
            ],
        ];

        $expectedAppObject = CollectionFactory::createDeepAppObject([
            'id' => 'some-specific-articles',
            'parent' => [
                'id' => 'all-articles',
                // 'parent' => null, // @todo Would be great to have a way to have itself as a foreign entity.
            ],
        ]);

        $model = new EntityModel(
            'category',
            [
                'id' => new StringModel(),
                'parent' => new ForeignEntityModel(
                    new EntityModel(
                        'category',
                        [
                            'id' => new StringModel(),
                        ],
                    ),
                    'id',
                    'parent_id',
                ),
            ],
        );

        self::assertEquals(
            $expectedAppObject,
            $this->em->convertDbRowsToAppObject($dbRows, $model, 1),
        );

        $parentModel = new EntityModel(
            'category',
            [
                'id' => new StringModel(),
                'children' => new EntityListModel(
                    new ForeignEntityModel(
                        new EntityModel(
                            'category',
                            [
                                'id' => new StringModel(),
                                'parent_id' => new StringModel(),
                            ],
                        ),
                        'parent_id',
                        'id',
                    )
                ),
            ],
        );

        $expectedParent = CollectionFactory::createDeepAppObject([
            'id' => 'all-articles',
            'children' => [
                [
                    'id' => 'some-specific-articles',
                    'parent_id' => 'all-articles',
                ],
                [
                    'id' => 'some-even-more-specific-articles',
                    'parent_id' => 'all-articles',
                ],
            ],
        ]);

        self::assertEquals(
            $expectedParent,
            $this->em->convertDbRowsToAppObject($dbRows, $parentModel, 0),
        );
    }

    public function testEntityListModel(): void
    {
        $dbRows = [
            '4',
            '7',
            '8',
        ];
        $expectedList = [
            4,
            7,
            8,
        ];
        $model = new ListModel(new IntModel(0, 10));
        $appData = $this->em->convertDbList($dbRows, $model);
        self::assertEquals($appData, $expectedList);
    }

    public function testSelfReferencingEntity(): void
    {
        $dbRows = [
            [
                'entity_id' => '1',
                'entity_parent_id' => '2',
            ],
            [
                'entity_id' => '2',
                'entity_parent_id' => '3',
            ],
            [
                'entity_id' => '3',
                'entity_parent_id' => null,
            ],
        ];
        $model = (new EntityModel(
            'entity',
            [
                'id' => new StringModel(),
                'parent_id' => new StringModel(isNullable: true),
            ],
        ))->addItselfAsProperty('parent', 'id', 'parent_id', true);
        $expected = CollectionFactory::createDeepAppObject([
            'id' => '1',
            'parent_id' => '2',
            'parent' => [
                'id' => '2',
                'parent_id' => '3',
                'parent' => [
                    'id' => '3',
                    'parent_id' => null,
                    'parent' => null,
                ],
            ],
        ]);
        $actual = $this->em->convertDbRowsToAppObject($dbRows, $model);
        self::assertEquals($expected, $actual);
    }

    public function testNullSubEntity(): void
    {
        $dbRows = [
            [
                'entity_id' => '1',
                'entity_parent_id' => null,
                'parent_id' => null,
                'parent_parent_id' => null,
            ],
        ];
        $model = new EntityModel(
            'entity',
            [
                'id' => new StringModel(),
                'parent_id' => new StringModel(isNullable: true),
                'parent' => new ForeignEntityModel(
                    new EntityModel(
                        'parent',
                        [
                            'id' => new IntModel(),
                            'parent_id' => new StringModel(),
                        ],
                    ),
                    'id',
                    'parent_id',
                    isNullable: true,
                ),
            ],
        );
        $expected = CollectionFactory::createDeepAppObject([
            'id' => '1',
            'parent_id' => null,
            'parent' => null,
        ]);
        $actual = $this->em->convertDbRowsToAppObject($dbRows, $model);
        self::assertEquals($expected, $actual);
    }

    public function testOuterJoin(): void
    {
        $dbRowsLeft = [
            [
                'person_id' => 0,
                'person_name' => 'Martin',
            ],
            [
                'person_id' => 1,
                'person_name' => 'Robert',
            ],
        ];
        $dbRowsRight = [
            [
                'school_id' => 1,
                'school_name' => 'UOD',
            ],
            [
                'school_id' => 2,
                'school_name' => 'GCU',
            ],
            [
                'school_id' => 3,
                'school_name' => 'HWU',
            ],
        ];
        $expected = [
            [
                'person_id' => 0,
                'person_name' => 'Martin',
                'school_id' => 1,
                'school_name' => 'UOD',
            ],
            [
                'person_id' => 1,
                'person_name' => 'Robert',
                'school_id' => 2,
                'school_name' => 'GCU',
            ],
            [
                'person_id' => null,
                'person_name' => null,
                'school_id' => 3,
                'school_name' => 'HWU',
            ],
        ];

        self::assertSame($expected, $this->em->outerJoinDbRows($dbRowsLeft, $dbRowsRight));
    }

    public function testConversionToList(): void
    {
        $articleModel = new EntityModel(
            'article',
            [
                'id' => new StringModel(),
                'author_id' => new IntModel(),
            ],
        );
        $personModel = new EntityModel(
            'person',
            [
                'id' => new IntModel(),
                'name' => new StringModel(),
                'articles' => new EntityListModel(
                    new ForeignEntityModel($articleModel, 'author_id', 'id'),
                ),
            ],
        );
        $dbRows = [
            [
                'person_id' => 0,
                'person_name' => 'Martin',
                'article_id' => 'un-article',
                'article_author_id' => 0,
            ],
            [
                'person_id' => 0,
                'person_name' => 'Martin',
                'article_id' => 'un-autre-article',
                'article_author_id' => 1,
            ],
            [
                'person_id' => 0,
                'person_name' => 'Martin',
                'article_id' => 'encore-un-article',
                'article_author_id' => 0,
            ],
            [
                'person_id' => 2,
                'person_name' => 'George',
                'article_id' => 'yet-another-article',
                'article_author_id' => 2,
            ],
        ];
        $expected = CollectionFactory::createDeepAppList([
            [
                'id' => 0,
                'name' => 'Martin',
                'articles' => [
                    [
                        'id' => 'un-article',
                        'author_id' => 0,
                    ],
                    [
                        'id' => 'encore-un-article',
                        'author_id' => 0,
                    ],
                ],
            ],
            [
                'id' => 2,
                'name' => 'George',
                'articles' => [
                    [
                        'id' => 'yet-another-article',
                        'author_id' => 2,
                    ],
                ],
            ],
        ]);

        self::assertEquals($expected, $this->em->convertDbRowsToEntityList($dbRows, $personModel));
    }

    public function testStringWithEnumConstraint(): void
    {
        $model = new StringModel(enumConstraint: new EnumConstraint(StringEnum::cases()));
        self::assertEquals(
            StringEnum::A->value,
            $this->em->convertDbScalar('a', $model)
        );
    }

    public function testFromStringEnum(): void
    {
        $model = new StringEnumModel(StringEnum::cases());
        self::assertEquals(
            StringEnum::A->value,
            $this->em->convertAppVarToDbScalar(StringEnum::A),
        );
        self::assertEquals(
            StringEnum::B->value,
            $this->em->convertAppVarToDbScalar(StringEnum::B),
        );
    }

    public function testToStringEnum(): void
    {
        $model = new StringEnumModel(StringEnum::cases());
        self::assertEquals(
            StringEnum::A,
            $this->em->convertDbScalar(StringEnum::A->value, $model),
        );
        self::assertEquals(
            StringEnum::B,
            $this->em->convertDbScalar(StringEnum::B->value, $model),
        );
    }

    public function testNullStringEnum(): void
    {
        self::assertNull(
            $this->em->convertDbScalar(null, new StringEnumModel(StringEnum::cases(), isNullable: true)),
        );

        $this->expectException(NullDbDataNotAllowedException::class);
        $this->em->convertDbScalar(null, new StringEnumModel(StringEnum::cases()));
    }

    public function testUnknownStringEnumCase(): void
    {
        $this->expectException(InvalidDbDataException::class);
        $this->em->convertDbScalar('non-existing', new StringEnumModel(StringEnum::cases(), isNullable: true));
    }
}
