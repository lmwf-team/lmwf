<?php

declare(strict_types=1);

namespace LMWF\Tests\Database\Struct;

use InvalidArgumentException;
use LMWF\Database\Struct\DatabaseConf;
use LMWF\Database\Struct\SchemaConf;
use LMWF\ErrorHandling\Enum\ExceptionCode;
use PHPUnit\Framework\TestCase;

final class DatabaseConfTest extends TestCase
{
    public function testValidName(): void
    {
        self::assertSame('my_app-2', $this->createConf('my_app-2')->name);
    }

    public function testNameCannotContainSql(): void
    {
        foreach (['app`; DROP DATABASE other; --', 'app;', "app\n", 'my app'] as $name) {
            try {
                $this->createConf($name);
                self::fail("The name '$name' was accepted.");
            } catch (InvalidArgumentException $e) {
                self::assertSame(ExceptionCode::DATABASE_STRUCT_DATABASECONF_INVALID_NAME->value, $e->getCode());
            }
        }
    }

    public function testTablesVersionCannotExceedLatestVersion(): void
    {
        $this->expectExceptionCode(ExceptionCode::DATABASE_STRUCT_SCHEMACONF_TABLES_VERSION_TOO_HIGH->value);
        new SchemaConf(tables: [], tablesVersion: 1);
    }

    /**
     * @param non-empty-string $name
     */
    private function createConf(string $name): DatabaseConf
    {
        return new DatabaseConf('localhost', $name, 'user', 'password', '/sql', new SchemaConf(tables: []));
    }
}
