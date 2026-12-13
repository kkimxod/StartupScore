# Лабораторная №2. SQL, MySQL, PDO, главная страница

Проект: StartupScore, версия 2. Развивает lab-01 и сохраняет её функции (`/health`, `/about`, `/score`).

## Цель
Подключить MySQL через PDO с подготовленными запросами, спроектировать схему данных, добавить демонстрационные данные и вывести рейтинг на главной странице.

## Что нового относительно lab-01
- База данных: таблицы `categories`, `startups`, `evaluations` (`sql/schema.sql`), 10 демонстрационных стартапов из 7 категорий (`sql/seed.sql`). Демо-данные помечены `is_demo = 1`.
- Слой доступа к данным: `Connection` (ленивое PDO-подключение), `StartupRepositoryInterface`, `PdoStartupRepository`, `InMemoryStartupRepository` (для тестов).
- Главная страница `/`: карточки статистики, фильтр по категории, таблица рейтинга по убыванию балла.
- Карточка стартапа `/startups/{id}`: значения критериев, нормализация, вес и вклад. Расчёт делает PHP (`ScoreCalculator`).
- JSON API: `/api/startups`, `/api/startups/{id}`.
- Шаблоны `templates/` и простой `View` (Bootstrap 5 с CDN, боковая панель).
- Ошибки: 404 (страница и API), 503 при недоступной БД; `/health` работает без БД.
- Тесты: `ScoreCalculatorTest`, `KernelTest`, `SeedConsistencyTest` (баллы в seed.sql совпадают с калькулятором).

## Файлы
Изменены: `composer.json`, `public/index.php`, `src/Http/Kernel.php`. Добавлены: `src/Database/`, `src/Repository/`, `src/View/`, `templates/`, `sql/`, `.env.example`, `docs/er-diagram.md`, `docs/ai/lab-02.md`, `tests/KernelTest.php`, `tests/SeedConsistencyTest.php`.

## Запуск
1. Поднимите MySQL 8 и выполните:
```bash
mysql -u root -p < sql/schema.sql
mysql -u root -p < sql/seed.sql
```
2. Создайте пользователя БД (под своим паролем):
```sql
CREATE USER 'startupscore'@'%' IDENTIFIED BY 'change_me';
GRANT ALL PRIVILEGES ON startupscore.* TO 'startupscore'@'%';
```
3. Скопируйте `.env.example` в `.env` и впишите пароль.
4. В папке lab-02:
```bash
composer install
php -S localhost:8000 -t public
```
5. Откройте `/`.

## Проверка
```bash
composer test
```
Тесты не требуют MySQL. Вручную: главная показывает 10 стартапов, фильтр по категории работает, карточка открывается, `/api/startups` отдаёт JSON, `/score?...` считает балл.

## Технические решения
- Только подготовленные запросы PDO, `ERRMODE_EXCEPTION`, `EMULATE_PREPARES=false`.
- Экранирование вывода через `htmlspecialchars` (функция `e()`).
- Баллы считаются на сервере; в БД хранится результат оценки.

## Статус проверки
Код lab-02 написан без запуска (в среде автора нет PHP и MySQL). Пока вы не запустили `composer test` и не открыли сайт, работоспособность не подтверждена.
