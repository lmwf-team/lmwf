<?php

declare(strict_types=1);

namespace LMWF\Database;

use LMWF\Database\Enum\DbCodeErr;
use LMWF\Database\Enum\DbCodeOk;
use LMWF\Database\Struct\DatabaseConf;
use LMWF\Database\Struct\DbErr;
use LMWF\Database\Struct\SqlFile;
use LMWF\ErrorHandling\Enum\ExceptionCode;
use LMWF\Profiling\Profiler;
use PDO;
use Pdo\Mysql;
use PDOException;
use PDOStatement;
use UnexpectedValueException;

/**
 * Executes the SQL written by the developer, and creates or updates the app's
 * database.
 *
 * In queries, data must be replaced by "?" or ":name", and given separately as
 * parameters. Never put it directly in the query, as it would allow SQL
 * injections.
 *
 * @phpstan-import-type dbscalar from DbEntityManager
 * @phpstan-import-type dbrow from DbEntityManager
 */
final class DatabaseManager
{
    private SqlFileReader $fileReader;

    /**
     * @param ?PDO $pdo The connection to use for queries. By default, it is
     * opened by the first query.
     */
    public function __construct(
        private readonly DatabaseConf $conf,
        private ?PDO $pdo = null,
    ) {
        $this->fileReader = new SqlFileReader($conf->sqlDirPath);
    }

    /**
     * Execute a query that returns rows.
     *
     * @param array<int|string, dbscalar> $params
     * @return list<dbrow>
     */
    public function fetchRows(string $query, array $params = []): array
    {
        /** @var list<dbrow> $rows */
        $rows = $this->execute($query, $params)->fetchAll(PDO::FETCH_ASSOC);
        return $rows;
    }

    /**
     * Same as fetchRows(), for a query stored in a file.
     *
     * @param array<int|string, dbscalar> $params
     * @return list<dbrow>
     */
    public function fetchRowsFromFile(SqlFile $file, array $params = []): array
    {
        return $this->fetchRows($this->fileReader->read($file), $params);
    }

    /**
     * Execute a query that changes data.
     *
     * @param array<int|string, dbscalar> $params
     * @return DbCodeOk|DbErr An error if the data does not respect a constraint
     * of the database. Any other error is a mistake in the query or a problem
     * with the server, and throws a PDOException.
     */
    #[\NoDiscard]
    public function run(string $query, array $params = []): DbCodeOk|DbErr
    {
        try {
            $this->execute($query, $params);
            return DbCodeOk::Ok;
        } catch (PDOException $e) {
            $sqlState = $e->errorInfo[0] ?? null;
            $code = $e->errorInfo[1] ?? null;
            // MySQL does not use the same SQLSTATE for CHECK constraints (3819).
            if ('23000' !== $sqlState && 3819 !== $code) {
                throw $e;
            }
            return new DbErr(match ($code) {
                1062 => DbCodeErr::DuplicateKey,
                1451 => DbCodeErr::CannotUpdateOrDeleteParentRow,
                default => DbCodeErr::OtherConstraintFailure,
            }, $e);
        }
    }

    /**
     * Same as run(), for a query stored in a file.
     *
     * @param array<int|string, dbscalar> $params
     */
    #[\NoDiscard]
    public function runFile(SqlFile $file, array $params = []): DbCodeOk|DbErr
    {
        return $this->run($this->fileReader->read($file), $params);
    }

    public function getLastInsertId(): string
    {
        $id = $this->getPdo()->lastInsertId();
        if (false === $id) {
            throw new UnexpectedValueException(
                'The ID of the last inserted row is not available.',
                ExceptionCode::DATABASE_DATABASEMANAGER_NO_LAST_INSERT_ID->value,
            );
        }
        return $id;
    }

    public function beginTransaction(): void
    {
        $this->getPdo()->beginTransaction();
    }

    public function commit(): void
    {
        $this->getPdo()->commit();
    }

    public function rollBack(): void
    {
        $this->getPdo()->rollBack();
    }

    /**
     * Create the database if it does not exist, and update its tables and views
     * to the latest version.
     *
     * Meant to be called by a script of the app (e.g. during a deployment), not
     * while handling a request.
     */
    public function createOrUpdate(): void
    {
        $this->openConnection('')->exec("CREATE DATABASE IF NOT EXISTS `{$this->conf->name}`");
        new SchemaManager($this->conf->schema, $this->fileReader)
            ->createOrUpdate($this->openConnection($this->conf->name, allowsMultiStatements: true));
    }

    /**
     * Delete the database and ALL OF ITS DATA.
     */
    public function drop(): void
    {
        $this->openConnection('')->exec("DROP DATABASE `{$this->conf->name}`");
        $this->pdo = null;
    }

    /**
     * @param array<int|string, dbscalar> $params
     */
    private function execute(string $query, array $params): PDOStatement
    {
        $pdo = $this->getPdo();
        $time = Profiler::start();
        try {
            $stmt = $pdo->prepare($query);
            if (false === $stmt) {
                throw new UnexpectedValueException(
                    "Could not prepare the query '$query'.",
                    ExceptionCode::DATABASE_DATABASEMANAGER_QUERY_FAILED->value,
                );
            }
            $stmt->execute($params);
            return $stmt;
        } finally {
            Profiler::$dbTime += Profiler::end($time);
        }
    }

    private function getPdo(): PDO
    {
        return $this->pdo ??= $this->openConnection($this->conf->name);
    }

    /**
     * @param string $dbName Empty to only connect to the server.
     * @param bool $allowsMultiStatements Whether a query can contain several
     * statements. Disabled by default, to limit the impact of an SQL injection.
     */
    private function openConnection(string $dbName, bool $allowsMultiStatements = false): PDO
    {
        return new PDO(
            "mysql:host={$this->conf->host};port={$this->conf->port};charset=utf8mb4"
                . ('' === $dbName ? '' : ";dbname=$dbName"),
            $this->conf->username,
            $this->conf->password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                Mysql::ATTR_MULTI_STATEMENTS => $allowsMultiStatements,
            ],
        );
    }
}
