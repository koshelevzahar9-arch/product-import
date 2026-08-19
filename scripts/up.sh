#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
test -f .env || cp .env.example .env
docker compose up -d --build db rabbitmq
docker compose run --rm --build app composer install --prefer-dist --no-interaction
(cd frontend && npm install && npm run build)
docker compose up -d --build
echo "Open http://localhost:8080  (admin@local.test / admin123)"
