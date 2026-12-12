# Лабораторная №1. PHP, HTTP, Composer, front controller

Проект: StartupScore, первая версия.

## Цель
Создать простое PHP-приложение с Composer, PSR-4, front controller, доменной логикой и тестами. Предметная область: оценка IT-стартапов методом взвешенных сумм `S = Σ(w·r)`.

## Реализовано
- `GET /health`: JSON со статусом и временем.
- `GET /about`: HTML со списком критериев и весов.
- `GET /score?financial=..&market=..&team=..&innovation=..&competitiveness=..&scalability=..&risk=..`: расчёт на сервере. Значения 0–100; для критерия «риски» шкала инвертируется.
- Ошибки: 400 (неверные данные), 404, 405.
- Тесты PHPUnit для расчёта и маршрутов.

## Файлы
`composer.json`, `phpunit.xml`, `public/index.php`, `src/Domain/Criterion.php`, `src/Domain/ScoreCalculator.php`, `src/Http/Kernel.php`, `tests/ScoreCalculatorTest.php`, `docs/ai/lab-01.md`.

## Запуск
```bash
cd lab-01
composer install
php -S localhost:8000 -t public
```

## Проверка
```bash
curl -i localhost:8000/health
curl "localhost:8000/score?financial=80&market=70&team=60&innovation=90&competitiveness=50&scalability=40&risk=30"   # ожидается score 69
curl -i localhost:8000/unknown   # 404
composer test
```

## Статус проверки
Код не запускался в среде автора: там нет PHP. Пока вы не запустили команды выше, работоспособность не подтверждена.
