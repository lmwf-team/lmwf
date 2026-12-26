<?php

declare(strict_types=1);

namespace LMWF\Database\Struct;

use InvalidArgumentException;
use LMWF\ErrorHandling\Enum\ExceptionCode;

/**
 * Settings of the Database module. Only MySQL and MariaDB are supported.
 */
final readonly class DatabaseConf
{
    /**
     * @param non-empty-string $host
     * @param non-empty-string $name The name of the database. Can only contain
     * unaccented letters, digits, "_", "$" and "-".
     * @param non-empty-string $sqlDirPath The absolute path to the folder of
     * the SQL files, without trailing slash.
     */
    public function __construct(
        public string $host,
        public string $name,
        public string $username,
        #[\SensitiveParameter]
        public string $password,
        public string $sqlDirPath,
        public SchemaConf $schema,
        public int $port = 3306,
    ) {
        // The name of a database cannot be a parameter of a prepared statement.
        if (1 !== preg_match('/^[a-zA-Z0-9_$-]+$/D', $name)) {
            throw new InvalidArgumentException(
                "The database name '$name' contains characters that are not allowed.",
                ExceptionCode::DATABASE_STRUCT_DATABASECONF_INVALID_NAME->value,
            );
        }
    }
}
