#!/usr/bin/env bash
# amonet · deploy wrapper
# Author: Tomeu Marqueño
# Runs the PHP deploy inside the amonet_app container.

set -euo pipefail

CONTAINER="${AMONET_CONTAINER:-amonet_app}"

if ! docker ps --format '{{.Names}}' | grep -q "^${CONTAINER}$"; then
  echo "✗ container '${CONTAINER}' is not running. Start it with: docker compose up -d"
  exit 1
fi

echo "→ running amonet-deploy.php inside ${CONTAINER}"
docker exec "${CONTAINER}" php altres/tools/amonet-deploy.php "$@"
