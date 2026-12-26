#!/bin/bash
set -euo pipefail
LMWF_DIR_PATH="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"

run_phpcs() {
    "$LMWF_DIR_PATH/vendor/bin/phpcs" --standard="$LMWF_DIR_PATH/dev/phpcs/phpcs.xml" --basepath="$LMWF_DIR_PATH" -qn --runtime-set ignore_warnings_on_exit 1 "$@"
}

# Neither phpcs nor PHPStan look at the files that are not PHP files. The
# documentation generated in src/.phpdoc is not committed.
invalid_paths="$(find "$LMWF_DIR_PATH/src" -path "$LMWF_DIR_PATH/src/.phpdoc" -prune -o \( -type d -empty -o ! -type d ! -name '*.php' \) -print)"
if [[ -n "$invalid_paths" ]]; then
    printf 'src must only contain PHP files, and folders containing them:\n%s\n' "$invalid_paths" >&2
    exit 1
fi

run_phpcs "$LMWF_DIR_PATH/src"
run_phpcs --exclude=PSR1.Classes.ClassDeclaration "$LMWF_DIR_PATH/tests"
