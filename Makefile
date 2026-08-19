.PHONY: up down logs test fixtures frontend e2e consume

up:
	test -f .env || cp .env.example .env
	docker compose up -d --build db rabbitmq
	docker compose run --rm --build app composer install --prefer-dist --no-interaction
	$(MAKE) frontend
	docker compose up -d --build

frontend:
	cd frontend && npm install && npm run build

down:
	docker compose down

logs:
	docker compose logs -f app worker nginx

test:
	docker compose exec app vendor/bin/phpunit
	docker compose exec app vendor/bin/phpstan analyse
	docker compose exec app vendor/bin/php-cs-fixer fix --dry-run --diff

fixtures:
	docker compose exec app php bin/console fixtures:load

e2e:
	cd frontend && npx playwright install chromium && npx playwright test

consume:
	docker compose exec worker php bin/console messenger:consume
