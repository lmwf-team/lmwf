<?php

declare(strict_types=1);

namespace LMWF\Tests\Database;

use LMWF\Database\DatabaseManager;
use LMWF\Database\Enum\DbCodeErr;
use LMWF\Database\Enum\DbCodeOk;
use LMWF\Database\Struct\DbErr;
use LMWF\Database\Struct\SqlFile;
use LMWF\Tests\Example\AppConf;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

/**
 * Uses SQLite, as it does not need a server.
 */
final class DatabaseManagerTest extends TestCase
{
    private const string SELECT_ALL = 'SELECT * FROM e_item ORDER BY item_id';

    public function testRunAndFetchRows(): void
    {
        $db = $this->createManager();
        self::assertSame(DbCodeOk::Ok, $db->run('INSERT INTO e_item VALUES (?, ?)', ['a', 'Item A']));
        self::assertSame(DbCodeOk::Ok, $db->run('INSERT INTO e_item VALUES (?, ?)', ['b', "'; DROP TABLE e_item; --"]));

        self::assertSame([
            ['item_id' => 'a', 'item_name' => 'Item A'],
            ['item_id' => 'b', 'item_name' => "'; DROP TABLE e_item; --"],
        ], $db->fetchRows(self::SELECT_ALL));
        self::assertSame([], $db->fetchRows('SELECT * FROM e_item WHERE item_id = ?', ['c']));
    }

    public function testFiles(): void
    {
        $db = $this->createManager();
        self::assertSame(DbCodeOk::Ok, $db->runFile(new SqlFile('stmt_item_add.sql'), ['id' => 'a', 'name' => 'Item A']));
        self::assertSame(
            [['item_id' => 'a', 'item_name' => 'Item A']],
            $db->fetchRowsFromFile(new SqlFile('stmt_item_find.sql'), ['a']),
        );
    }

    public function testConstraintFailureIsReturned(): void
    {
        $db = $this->createManager();
        self::assertSame(DbCodeOk::Ok, $db->run('INSERT INTO e_item VALUES (?, ?)', ['a', 'Item A']));

        self::assertInstanceOf(DbErr::class, $db->run('INSERT INTO e_item VALUES (?, ?)', ['a', 'Item A']));
    }

    public function testMySqlErrorCodes(): void
    {
        foreach (
            [
                ['23000', 1062, DbCodeErr::DuplicateKey],
                ['23000', 1451, DbCodeErr::CannotUpdateOrDeleteParentRow],
                ['23000', 1452, DbCodeErr::OtherConstraintFailure],
                ['HY000', 3819, DbCodeErr::OtherConstraintFailure],
            ] as [$sqlState, $errorCode, $expected]
        ) {
            $exception = new PDOException();
            $exception->errorInfo = [$sqlState, $errorCode, ''];
            $pdo = self::createStub(PDO::class);
            $pdo->method('prepare')->willThrowException($exception);

            $result = new DatabaseManager(AppConf::database(), $pdo)->run('UPDATE e_item SET item_id = 1');
            self::assertInstanceOf(DbErr::class, $result);
            self::assertSame($expected, $result->code);
        }
    }

    public function testMistakeInQueryThrows(): void
    {
        $this->expectException(PDOException::class);
        $result = $this->createManager()->run('INSERT INTO unknown_table VALUES (1)');
        self::fail('The mistake was not reported: ' . $result::class);
    }

    public function testTransactions(): void
    {
        $db = $this->createManager();
        $db->beginTransaction();
        self::assertSame(DbCodeOk::Ok, $db->run('INSERT INTO e_item VALUES (?, ?)', ['a', 'Item A']));
        $db->rollBack();
        self::assertSame([], $db->fetchRows(self::SELECT_ALL));

        $db->beginTransaction();
        self::assertSame(DbCodeOk::Ok, $db->run('INSERT INTO e_item VALUES (?, ?)', ['a', 'Item A']));
        $db->commit();
        self::assertCount(1, $db->fetchRows(self::SELECT_ALL));
        self::assertSame('1', $db->getLastInsertId());
    }

    private function createManager(): DatabaseManager
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE e_item (item_id VARCHAR(255) PRIMARY KEY, item_name VARCHAR(255) NOT NULL)');
        return new DatabaseManager(AppConf::database(), $pdo);
    }
}
