# Таблица маршрутов (lab-06)

Параметр `{id}` принимает только цифры.

| Метод | Путь | Имя | Доступ | Описание |
|---|---|---|---|---|
| GET | `/` | home | все | Рейтинг: `?q=`, `?category=`, `?sort=`, `?page=` |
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
| POST | `/startups/{id}/reviews` | review_create | вошедший | Оставить отзыв (CSRF) |
| POST | `/reviews/{id}/delete` | review_delete | автор или админ | Удалить отзыв (CSRF) |
| GET | `/analytics` | analytics | все | Сводка, графики, топ-5 |
| GET | `/compare` | compare | все | Сравнение, `?ids[]=1&ids[]=2` |
| GET | `/analytics/export.csv` | analytics_export | все | Выгрузка рейтинга в CSV |
| GET | `/api/analytics` | api_analytics | все | Сводка в JSON |
| GET | `/api/startups` | api_startups | все | Список в JSON |
| GET | `/api/startups/{id}` | api_startup | все | Один стартап в JSON |

Параметры главной страницы: `q` — поиск по названию, `category` — фильтр, `sort` — `score_desc`, `score_asc`, `name`, `year_desc`, `page` — номер страницы (по 6 на страницу).
