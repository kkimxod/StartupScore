<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> — StartupScore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --navy: #0b2447; --sky: #19a7ce; --bg: #f4f6fa; }
        body { background: var(--bg); }
        .sidebar { background: var(--navy); min-height: 100vh; }
        .sidebar .brand { color: #fff; font-weight: 700; font-size: 1.25rem; }
        .sidebar .nav-link { color: #c9d6ea; border-radius: .5rem; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,.1); color: #fff; }
        .card { border: 0; border-radius: .75rem; box-shadow: 0 1px 3px rgba(11,36,71,.08); }
        .stat-label { color: #6b7a90; font-size: .85rem; }
        .stat-value { color: var(--navy); font-size: 1.6rem; font-weight: 700; }
        .progress-bar { background: var(--sky); }
        @media (max-width: 767.98px) { .sidebar { min-height: auto; } }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <nav class="col-md-3 col-lg-2 sidebar p-3">
            <div class="brand mb-3">StartupScore</div>
            <ul class="nav flex-md-column gap-1">
                <li class="nav-item"><a class="nav-link" href="/">Рейтинг</a></li>
                <?php if ($currentUser !== null): ?>
                    <li class="nav-item"><a class="nav-link" href="/startups/new">Добавить стартап</a></li>
                <?php endif; ?>
                <li class="nav-item"><a class="nav-link" href="/analytics">Аналитика</a></li>
                <li class="nav-item"><a class="nav-link" href="/compare">Сравнение</a></li>
                <li class="nav-item"><a class="nav-link" href="/about">О системе</a></li>
                <li class="nav-item"><a class="nav-link" href="/api/startups">API (JSON)</a></li>
                <li class="nav-item"><a class="nav-link" href="/health">Проверка</a></li>
            </ul>

            <hr class="text-secondary">
            <?php if ($currentUser !== null): ?>
                <div class="text-white-50 small mb-2">
                    Вы вошли как<br><span class="text-white"><?= e($currentUser['name']) ?></span>
                    <?php if ($isAdmin): ?><span class="badge bg-info text-dark ms-1">админ</span><?php endif; ?>
                </div>
                <form method="post" action="/logout">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <button class="btn btn-outline-light btn-sm w-100" type="submit">Выйти</button>
                </form>
            <?php else: ?>
                <a class="btn btn-info btn-sm w-100 mb-2" href="/login">Войти</a>
                <a class="btn btn-outline-light btn-sm w-100" href="/register">Регистрация</a>
            <?php endif; ?>
        </nav>
        <main class="col-md-9 col-lg-10 p-3 p-md-4">
            <?php foreach ($flash as $f): ?>
                <div class="alert alert-<?= $f['type'] === 'success' ? 'success' : 'danger' ?>" role="alert"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
            <?= $content ?>
        </main>
    </div>
</div>
</body>
</html>
