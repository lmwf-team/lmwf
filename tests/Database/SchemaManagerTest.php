<?php

declare(strict_types=1);

namespace LMWF\Tests\Database;

use LMWF\Database\SchemaManager;
use LMWF\Database\SqlFileReader;
use LMWF\Database\Struct\SchemaConf;
use LMWF\Database\Struct\SqlFile;
use LMWF\ErrorHandling\Enum\ExceptionCode;
use PDO;
use PDOException;
use PDOStatement;
use PHPUnit\Framework\TestCase;

/**
 * Uses a fake connection, as SQLite does not support the queries of MySQL.
 */
final class SchemaManagerTest extends TestCase
{
    private const string TABLE = "CREATE TABLE e_item (\n    item_id VARCHAR(255) PRIMARY KEY\n);\n";
    private const string ALTER_1 = "ALTER TABLE e_item ADD item_name VARCHAR(255) NOT NULL;\n";
    private const string ALTER_2 = "ALTER TABLE e_item ADD item_is_visible BOOLEAN NOT NULL DEFAULT TRUE;\n";
    private const string VIEW = "CREATE OR REPLACE VIEW v_item_visible AS\n"
        . "SELECT * FROM e_item WHERE item_is_visible AND item_name NOT LIKE '%draft%';\n";

    /**
     * @var list<string> The queries from the app's files.
     */
    private array $queries = [];

    /**
     * @var ?int The version saved in the database.
     */
    private ?int $version = null;

    #[\Override]
    protected function setUp(): void
    {
        $this->queries = [];
        $this->version = null;
    }

    public function testCreate(): void
    {
        $this->createManager()->createOrUpdate($this->createPdo());

        self::assertSame([self::TABLE, self::ALTER_1, self::ALTER_2, self::VIEW], $this->queries);
        self::assertSame(2, $this->version);
    }

    public function testCreateWithTablesIncludingAlters(): void
    {
        $this->createManager(tablesVersion: 1)->createOrUpdate($this->createPdo());

        self::assertSame([self::TABLE, self::ALTER_2, self::VIEW], $this->queries);
        self::assertSame(2, $this->version);
    }

    public function testUpdateOnlyRunsNewAlters(): void
    {
        $this->version = 1;
        $this->createManager()->createOrUpdate($this->createPdo());
        self::assertSame([self::ALTER_2, self::VIEW], $this->queries);
        self::assertSame(2, $this->version);

        $this->queries = [];
        $this->createManager()->createOrUpdate($this->createPdo());
        self::assertSame([self::VIEW], $this->queries);
    }

    public function testFailedAlterIsNotSaved(): void
    {
        $this->version = 0;
        $this->assertUpdateFails($this->createPdo(failingQuery: self::ALTER_2));
        self::assertSame([self::ALTER_1], $this->queries);
        self::assertSame(1, $this->version);
    }

    /**
     * PDO does not report the error before the result of the second statement
     * is reached.
     */
    public function testErrorInSecondStatementOfFile(): void
    {
        $this->version = 1;
        $this->assertUpdateFails($this->createPdo(queryFailingLater: self::ALTER_2));
        self::assertSame(1, $this->version);
    }

    public function testMissingFile(): void
    {
        $manager = new SchemaManager(
            new SchemaConf(tables: [new SqlFile('missing.sql')]),
            new SqlFileReader(__DIR__ . '/../Example/sql'),
        );
        $this->expectExceptionCode(ExceptionCode::DATABASE_SQLFILEREADER_FILE_NOT_READABLE->value);
        $manager->createOrUpdate($this->createPdo());
    }

    private function assertUpdateFails(PDO $pdo): void
    {
        $exception = null;
        try {
            $this->createManager()->createOrUpdate($pdo);
        } catch (PDOException $e) {
            $exception = $e;
        }
        self::assertNotNull($exception, 'The error was not reported.');
    }

    /**
     * @param int<0, max> $tablesVersion
     */
    private function createManager(int $tablesVersion = 0): SchemaManager
    {
        return new SchemaManager(
            new SchemaConf(
                tables: [new SqlFile('e_item.sql', ['255'])],
                alters: [new SqlFile('alter_1.sql', ['255']), new SqlFile('alter_2.sql')],
                views: [new SqlFile('v_item_visible.sql')],
                tablesVersion: $tablesVersion,
            ),
            new SqlFileReader(__DIR__ . '/../Example/sql'),
        );
    }

    /**
     * @return PDO Stores the queries and the version instead of executing them.
     */
    private function createPdo(?string $failingQuery = null, ?string $queryFailingLater = null): PDO
    {
        $pdo = self::createStub(PDO::class);
        $pdo->method('query')->willReturnCallback(
            function (string $query) use ($failingQuery, $queryFailingLater): PDOStatement {
                $stmt = self::createStub(PDOStatement::class);
                if (str_contains($query, 'information_schema')) {
                    $stmt->method('fetchColumn')->willReturn($this->version === null ? false : SchemaManager::VERSION_TABLE);
                    return $stmt;
                }
                if (str_starts_with($query, 'SELECT version')) {
                    $stmt->method('fetchColumn')->willReturn($this->version ?? false);
                    return $stmt;
                }
                if ($query === $failingQuery) {
                    throw new PDOException();
                }
                if ($query === $queryFailingLater) {
                    $stmt->method('nextRowset')->willThrowException(new PDOException());
                } else {
                    $stmt->method('nextRowset')->willReturn(false);
                }
                $this->queries[] = $query;
                return $stmt;
            },
        );
        $pdo->method('exec')->willReturnCallback(function (string $query): int {
            if (preg_match('/^REPLACE INTO lmwf_schema .* VALUES \(1, (\d+)\)$/', $query, $matches) === 1) {
                $this->version = (int) $matches[1];
            }
            return 1;
        });
        return $pdo;
    }
}
