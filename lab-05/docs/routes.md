# Таблица маршрутов (lab-05)

Параметр `{id}` принимает только цифры. Доступ указан для каждого адреса.

| Метод | Путь | Имя | Доступ | Описание |
|---|---|---|---|---|
| GET | `/` | home | все | Рейтинг, фильтр `?category=` |
| GET | `/health` | health | все | JSON-проверка |
| GET | `/about` | about | все | Критерии и веса |
| GET | `/score` | score | все | Расчёт по query-параметрам |
| GET | `/login` | login_form | гость | Форма входа |
| POST | `/login` | login | гость | Проверка пароля (CSRF) |
| GET | `/register` | register_form | гость | Форма регистрации |
| POST | `/register` | register | гость | Создание аккаунта (CSRF) |
| POST | `/logout` | logout | вошедший | Выход (CSRF) |
| GET | `/startups/new` | startup_new | вошедший | Форма добавления |
| POST | `/startups` | startup_create | вошедший | Создание (CSRF, валидация) |
| GET | `/startups/{id}` | startup_show | все | Карточка стартапа |
| GET | `/startups/{id}/edit` | startup_edit | вошедший | Форма редактирования |
| POST | `/startups/{id}/edit` | startup_update | вошедший | Сохранение (CSRF) |
| POST | `/startups/{id}/delete` | startup_delete | админ | Удаление (CSRF) |
| GET | `/analytics` | analytics | все | Сводка, графики, топ-5 |
| GET | `/compare` | compare | все | Сравнение стартапов, `?ids[]=1&ids[]=2` |
| GET | `/analytics/export.csv` | analytics_export | все | Выгрузка рейтинга в CSV |
| GET | `/api/analytics` | api_analytics | все | Сводка в JSON |
| GET | `/api/startups` | api_startups | все | Список в JSON |
| GET | `/api/startups/{id}` | api_startup | все | Один стартап в JSON |

Коды ответов: 403 при отсутствии входа, недостатке прав или неверном CSRF-токене; 422 при ошибках валидации; 404 для неизвестного адреса; 405 для неверного метода; 503 при недоступной БД.
