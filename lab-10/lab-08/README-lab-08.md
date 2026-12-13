# Лабораторная №8. REST API StartupScore

Symfony-приложение с API для пользователей, стартапов и отзывов.

## Установка
Проект создаётся командами:
```
composer create-project symfony/skeleton:"7.4.*" lab-08
cd lab-08
composer require symfony/orm-pack symfony/serializer-pack symfony/validator symfony/security-bundle friendsofsymfony/rest-bundle nelmio/api-doc-bundle symfony/twig-bundle symfony/asset
```
Затем распакуйте этот архив поверх папки `lab-08` и выполните:
```
php bin/console doctrine:schema:create
php bin/phpunit
php -S localhost:8000 -t public
```

## Адреса
- API: `http://localhost:8000/api/startups`
- Swagger UI: `http://localhost:8000/api/doc`
- OpenAPI JSON: `http://localhost:8000/api/doc.json`

## Ограничения
Роль администратора проверяется заголовком `X-Role: admin`, полноценной аутентификации нет.
