# Импорт товаров

Тестовое: бэк на Slim + Doctrine, фронт на Angular, база Postgres, очередь RabbitMQ.

## Как запустить

Нужны Docker Desktop и Node 20.

Скопировать `.env.example` в `.env` и поднять стек:

```bash
make up
```

На винде, если нет make:

```powershell
powershell -File scripts\up.ps1
```

Дальше http://localhost:8080

- логин: `admin@local.test` / `admin123`
- сваггер: http://localhost:8080/api/docs
- rabbitmq: http://localhost:15672 (guest / guest)

Пример xlsx: `fixtures/products.xlsx`

## Страницы

- `/import` — загрузка файла в очередь
- `/products` — список, пагинация, фильтр по имени и цене
- `/products/:id` — карточка

Импорт идёт через messenger, не в том же http-запросе. Повторный импорт обновляет товар по `external_code`. Скидка: `(продажа - закупка) / продажа * 100`.

## Команды

```bash
make test
make fixtures
make e2e
make logs
make down
```

Фронт отдельно: `cd frontend && npm start` (прокси на 8080).
