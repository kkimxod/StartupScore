# AI log: lab-08

- Приложение: Symfony 7.4.26, PHP 8.3.33.
- Пакеты: friendsofsymfony/rest-bundle 3.9.0, nelmio/api-doc-bundle 5.14.0, Doctrine ORM 3.8.
- FOSRest используется для согласования формата: все маршруты `/api` отдают JSON.
- DTO отделены от сущностей: `CreateUserRequest`, `CreateStartupRequest`, `CreateReviewRequest`, `UpdateReviewStatusRequest`.
- Валидация через Symfony Validator, ответ 422 с массивом `errors`.
- Пароль не сериализуется: у свойства нет группы `user:read`.
- Роль для смены статуса отзыва проверяется заголовком `X-Role: admin`.
- Ошибки в едином формате `type/title/status/detail/errors`.
- Функциональные тесты: 22 (9 пользователи, 6 стартапы, 7 отзывы).
- Статус: код написан без запуска в среде ассистента. Проверка — `php bin/phpunit`.
