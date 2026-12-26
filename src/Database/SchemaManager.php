<?php

declare(strict_types=1);

namespace LMWF\Database;

use LMWF\Database\Struct\SchemaConf;
use LMWF\ErrorHandling\Enum\ExceptionCode;
use LMWF\ErrorHandling\Log;
use PDO;
use PDOStatement;
use UnexpectedValueException;

/**
 * Creates and updates the tables and views of an existing database.
 *
 * The version of the schema is saved in a table of the database, so that it
 * always matches it, even after restoring a backup.
 */
final readonly class SchemaManager
{
    public const string VERSION_TABLE = 'lmwf_schema';

    public function __construct(
        private SchemaConf $conf,
        private SqlFileReader $fileReader,
    ) {
    }

    /**
     * Create the tables if the schema has no version, execute the alters that
     * were not executed yet, then recreate the views.
     *
     * @param PDO $pdo Must allow several statements per query.
     */
    public function createOrUpdate(PDO $pdo): void
    {
        if (!$this->hasVersion($pdo)) {
            foreach ($this->conf->tables as $file) {
                $this->execute($pdo, $this->fileReader->read($file));
            }
            $pdo->exec(
                'CREATE TABLE ' . self::VERSION_TABLE . ' (id TINYINT UNSIGNED PRIMARY KEY, version INT UNSIGNED NOT NULL)',
            );
            $this->saveVersion($pdo, $this->conf->tablesVersion);
            Log::info("Tables created (schema version {$this->conf->tablesVersion}).");
        }

        $version = $this->getVersion($pdo);
        foreach (array_slice($this->conf->alters, $version) as $file) {
            $this->execute($pdo, $this->fileReader->read($file));
            // Saved each time, as MySQL cannot roll back a change of schema.
            $version++;
            $this->saveVersion($pdo, $version);
            Log::info("Schema updated to version $version.");
        }

        foreach ($this->conf->views as $file) {
            $this->execute($pdo, $this->fileReader->read($file));
        }
    }

    private function hasVersion(PDO $pdo): bool
    {
        $stmt = $this->query(
            $pdo,
            "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '"
                . self::VERSION_TABLE . "'",
        );
        return false !== $stmt->fetchColumn();
    }

    private function getVersion(PDO $pdo): int
    {
        $version = $this->query($pdo, 'SELECT version FROM ' . self::VERSION_TABLE)->fetchColumn();
        if (!is_int($version)) {
            throw new UnexpectedValueException(
                'The table ' . self::VERSION_TABLE . ' does not contain the version of the schema.',
                ExceptionCode::DATABASE_SCHEMAMANAGER_INVALID_VERSION->value,
            );
        }
        return $version;
    }

    private function saveVersion(PDO $pdo, int $version): void
    {
        $pdo->exec('REPLACE INTO ' . self::VERSION_TABLE . " (id, version) VALUES (1, $version)");
    }

    private function execute(PDO $pdo, string $sql): void
    {
        $stmt = $this->query($pdo, $sql);
        // PDO only reports the errors of a statement once its result is
        // reached, so all of them must be, not only the first one.
        do {
            $hasNext = $stmt->nextRowset();
        } while ($hasNext);
    }

    private function query(PDO $pdo, string $sql): PDOStatement
    {
        $stmt = $pdo->query($sql);
        if (false === $stmt) {
            throw new UnexpectedValueException(
                "Could not execute '$sql'.",
                ExceptionCode::DATABASE_SCHEMAMANAGER_QUERY_FAILED->value,
            );
        }
        return $stmt;
    }
}
