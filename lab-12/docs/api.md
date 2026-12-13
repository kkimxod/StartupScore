# StartupScore REST API (lab-08)

Базовый URL: `/api`. Формат: JSON. Ошибки: `type`, `title`, `status`, `detail`, `errors`.

## Эндпоинты

| Метод | Путь | Параметры / тело | Ответ | Коды |
|---|---|---|---|---|
| GET | `/api/users` | page, limit, search, status (role), sort | `{data, meta}` | 200, 400 |
| GET | `/api/users/{id}` | — | User | 200, 404 |
| POST | `/api/users` | name, email, password, role | User + Location | 201, 400, 409, 422 |
| PATCH | `/api/users/{id}` | любые поля | User | 200, 400, 404, 409, 422 |
| GET | `/api/startups` | page, limit, search, status, sort | `{data, meta}` | 200, 400 |
| GET | `/api/startups/{id}` | — | Startup | 200, 404 |
| POST | `/api/startups` | name, category, description, foundedYear, website, score, status | Startup + Location | 201, 400, 422 |
| GET | `/api/reviews` | page, limit, search, status, sort | `{data, meta}` | 200, 400 |
| GET | `/api/reviews/{id}` | — | Review | 200, 404 |
| POST | `/api/reviews` | startupId, userId, rating, text | Review + Location | 201, 400, 404, 422 |
| PATCH | `/api/reviews/{id}/status` | status: approved/rejected, заголовок `X-Role: admin` | Review | 200, 400, 403, 404, 409, 422 |

`page` >= 1, `limit` от 1 до 100. `sort` зависит от ресурса: users — id, name, email, created_at; startups — score, name, year, id; reviews — id, rating, created_at.

## OpenAPI
- Схема: `/api/doc.json`
- Swagger UI: `/api/doc`

## Запуск
```
php bin/console doctrine:schema:create
php -S localhost:8000 -t public
```

## Тесты
```
php bin/phpunit
```
