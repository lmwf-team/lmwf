#!/bin/bash

set -euo pipefail

docker compose exec lmwf_dsn dev/stan.sh --memory-limit 256M "$@"
