#!/bin/bash

set -euo pipefail
LMWF_DIR_PATH="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"

# Fails if a class does not belong to any module, as its dependencies would not be checked.
"$LMWF_DIR_PATH/vendor/bin/deptrac" debug:unassigned -c "$LMWF_DIR_PATH/dev/deptrac/deptrac.yaml"
"$LMWF_DIR_PATH/vendor/bin/deptrac" analyse -c "$LMWF_DIR_PATH/dev/deptrac/deptrac.yaml" --cache-file="$LMWF_DIR_PATH/.deptrac.cache" "$@"
