Copy-Item .env.example .env -ErrorAction SilentlyContinue
docker compose up -d --build db rabbitmq
docker compose run --rm --build app composer install --prefer-dist --no-interaction
Set-Location frontend
npm install
npm run build
Set-Location ..
docker compose up -d --build
Write-Host "Open http://localhost:8080  (admin@local.test / admin123)"
