<?php

declare(strict_types=1);

namespace LMWF\Database\Struct;

/**
 * An SQL file written by the developer. It can contain several statements.
 */
final readonly class SqlFile
{
    /**
     * @param non-empty-string $filename Relative to the folder of the schema's
     * SQL files.
     * @param list<string> $args Values for the placeholders (e.g. "%1$s") of
     * the file, which are the ones of sprintf. This avoids repeating the app's
     * constants in SQL. The values are not escaped: they must come from the
     * code, never from a user. If empty, the file is executed as is, and "%"
     * does not need to be escaped.
     */
    public function __construct(
        public string $filename,
        public array $args = [],
    ) {
    }
}
