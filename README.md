# Приложение для работы с балансом пользователей (PHP / Laravel)

## Настройка базы данных:

```
cp .env.example .env
```

Отредактируйте .env файл:

```
DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=balance_app
DB_USERNAME=balance_user
DB_PASSWORD=balance_password
```


## Локальный запуск:
```bash
docker compose up app-webserver
docker compose run --rm composer install
docker compose run --rm artisan migrate
docker compose run --rm artisan db:seed

```

## API Endpoints

### Пополнение баланса

```
POST /api/balance/deposit
Content-Type: application/json

{
    "user_id": 1,
    "amount": 100.50,
    "comment": "Пополнение баланса"
}
```
### Списание с баланса

```
POST /api/balance/withdraw
Content-Type: application/json

{
    "user_id": 1,
    "amount": 50.25,
    "comment": "Оплата услуги"
}
```

### Перевод между пользователями

```
POST /api/balance/transfer
Content-Type: application/json

{
    "from_user_id": 1,
    "to_user_id": 2,
    "amount": 30.00,
    "comment": "Перевод другу"
}
```

### Получение баланса

```
GET /api/balance/{userId}
```

### История транзакций

```
GET /api/balance/{userId}/history
```

## Запуск тестов:

```
docker compose run --rm artisan test tests/Unit/Services/BalanceServiceTest.php
```