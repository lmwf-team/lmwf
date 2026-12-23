#!/bin/bash

set -euo pipefail

docker compose exec lmwf_dsn dev/test.sh "$@"
