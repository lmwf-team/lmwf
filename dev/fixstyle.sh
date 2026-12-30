#!/bin/bash

set -euo pipefail
LMWF_DIR_PATH="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"

"$LMWF_DIR_PATH/vendor/bin/phpcbf" --standard="$LMWF_DIR_PATH/dev/phpcs/phpcs.xml" "$LMWF_DIR_PATH/src" "$LMWF_DIR_PATH/dev/phpstan/src" "$LMWF_DIR_PATH/tests"