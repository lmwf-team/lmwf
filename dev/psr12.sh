#!/bin/bash
set -euo pipefail
LMWF_DIR_PATH="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"

run_phpcs() {
    "$LMWF_DIR_PATH/vendor/bin/phpcs" --standard="$LMWF_DIR_PATH/dev/phpcs/phpcs.xml" --basepath="$LMWF_DIR_PATH" -qn --runtime-set ignore_warnings_on_exit 1 "$@"
}

run_phpcs "$LMWF_DIR_PATH/src" "$LMWF_DIR_PATH/dev/phpstan/src"
run_phpcs --exclude=PSR1.Classes.ClassDeclaration "$LMWF_DIR_PATH/tests"
