<?php

declare(strict_types=1);

namespace LMWF\Database;

use LMWF\Database\Struct\SqlFile;
use LMWF\ErrorHandling\Enum\ExceptionCode;
use UnexpectedValueException;

final readonly class SqlFileReader
{
    public function __construct(
        private string $sqlDirPath,
    ) {
    }

    /**
     * @return string The content of the file, with its placeholders replaced.
     */
    public function read(SqlFile $file): string
    {
        $path = "{$this->sqlDirPath}/{$file->filename}";
        $sql = is_file($path) ? file_get_contents($path) : false;
        if (false === $sql) {
            throw new UnexpectedValueException(
                "Could not read the SQL file '$path'.",
                ExceptionCode::DATABASE_SQLFILEREADER_FILE_NOT_READABLE->value,
            );
        }
        return [] === $file->args ? $sql : sprintf($sql, ...$file->args);
    }
}
