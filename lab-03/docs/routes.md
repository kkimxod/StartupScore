# Таблица маршрутов (lab-03)

Соответствует `Kernel::__construct()`. Параметр `{id}` принимает только цифры.

| Метод | Путь | Имя | Описание |
|---|---|---|---|
| GET | `/` | home | Рейтинг, фильтр `?category=` |
| GET | `/health` | health | JSON-проверка |
| GET | `/about` | about | Критерии и веса |
| GET | `/score` | score | Расчёт по query-параметрам (JSON) |
| GET | `/startups/new` | startup_new | Форма добавления |
| POST | `/startups` | startup_create | Создание (CSRF, валидация) |
| GET | `/startups/{id}` | startup_show | Карточка стартапа |
| GET | `/startups/{id}/edit` | startup_edit | Форма редактирования |
| POST | `/startups/{id}/edit` | startup_update | Сохранение (CSRF, валидация) |
| POST | `/startups/{id}/delete` | startup_delete | Удаление (CSRF) |
| GET | `/api/startups` | api_startups | Список в JSON |
| GET | `/api/startups/{id}` | api_startup | Один стартап в JSON |

Ответы: 404 для неизвестного пути, 405 с заголовком `Allow` для неверного метода, 403 при неверном CSRF-токене, 422 при ошибках валидации, 503 при недоступной БД.
