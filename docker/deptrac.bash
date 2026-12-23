#!/bin/bash

set -euo pipefail

docker compose exec lmwf_dsn dev/deptrac.sh "$@"
