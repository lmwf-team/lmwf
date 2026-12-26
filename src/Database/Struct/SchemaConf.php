<?php

declare(strict_types=1);

namespace LMWF\Database\Struct;

use InvalidArgumentException;
use LMWF\ErrorHandling\Enum\ExceptionCode;

/**
 * The files that define the schema of the database. In each list, files are
 * executed in order.
 */
final readonly class SchemaConf
{
    /**
     * @param list<SqlFile> $tables Create the tables.
     * @param list<SqlFile> $alters Update the tables. The first one updates the
     * schema to version 1, the second one to version 2, and so on: only add new
     * files at the end.
     * @param list<SqlFile> $views Create or replace the views. They are
     * executed after each update.
     * @param int<0, max> $tablesVersion The version of the schema that $tables
     * creates, i.e. the number of alters that they already include.
     */
    public function __construct(
        public array $tables,
        public array $alters = [],
        public array $views = [],
        public int $tablesVersion = 0,
    ) {
        if ($tablesVersion > count($alters)) {
            throw new InvalidArgumentException(
                "The tables cannot be at version $tablesVersion, as the latest version is " . count($alters) . '.',
                ExceptionCode::DATABASE_STRUCT_SCHEMACONF_TABLES_VERSION_TOO_HIGH->value,
            );
        }
    }
}
