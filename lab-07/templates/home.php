<?php
// Собираем ссылки для страниц, сохраняя фильтр, поиск и сортировку.
$pageUrl = static function (int $p) use ($selected, $search, $sort): string {
    return '/?' . http_build_query(array_filter([
        'category' => $selected,
        'q' => $search,
        'sort' => $sort,
        'page' => $p,
    ], static fn ($v) => $v !== '' && $v !== null));
};
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="h3 mb-1">Рейтинг стартапов</h1>
        <p class="text-secondary mb-0">Оценка инвестиционной привлекательности методом взвешенных сумм.</p>
    </div>
    <?php if ($currentUser !== null): ?>
        <a class="btn btn-primary" href="/startups/new">Добавить стартап</a>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="card p-3"><div class="stat-label">Стартапов</div><div class="stat-value"><?= (int) $stats['count'] ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="card p-3"><div class="stat-label">Средний балл</div><div class="stat-value"><?= e(number_format($stats['average'], 2, ',', '')) ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="card p-3"><div class="stat-label">Категорий</div><div class="stat-value"><?= (int) $stats['categories'] ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="card p-3"><div class="stat-label">Лидер рейтинга</div><div class="stat-value fs-5"><?= $stats['top'] !== null ? e($stats['top']['name']) : '—' ?></div></div></div>
</div>

<div class="card p-3">
    <form method="get" action="/" class="row g-2 align-items-end mb-3">
        <div class="col-12 col-md-4">
            <label for="q" class="form-label">Поиск по названию</label>
            <input id="q" name="q" type="search" class="form-control" value="<?= e($search) ?>" placeholder="Например, Eco">
        </div>
        <div class="col-6 col-md-3">
            <label for="category" class="form-label">Категория</label>
            <select id="category" name="category" class="form-select">
                <option value="">Все категории</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= e($c) ?>"<?= $selected === $c ? ' selected' : '' ?>><?= e($c) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label for="sort" class="form-label">Сортировка</label>
            <select id="sort" name="sort" class="form-select">
                <option value="score_desc"<?= $sort === 'score_desc' ? ' selected' : '' ?>>По баллу (выше)</option>
                <option value="score_asc"<?= $sort === 'score_asc' ? ' selected' : '' ?>>По баллу (ниже)</option>
                <option value="name"<?= $sort === 'name' ? ' selected' : '' ?>>По названию</option>
                <option value="year_desc"<?= $sort === 'year_desc' ? ' selected' : '' ?>>По году (новые)</option>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1" type="submit">Найти</button>
            <a class="btn btn-outline-secondary" href="/" title="Сбросить">Сброс</a>
        </div>
    </form>

    <p class="text-secondary small mb-2">Найдено: <?= (int) $pagination['total'] ?>.</p>

    <?php if ($rows === []): ?>
        <div class="alert alert-info mb-0">Ничего не найдено. Измените запрос или сбросьте фильтры.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>#</th><th>Стартап</th><th>Категория</th><th style="min-width:160px">Балл</th><th>Оценка</th></tr></thead>
                <tbody>
                    <?php foreach ($rows as $i => $row): ?>
                        <tr>
                            <td><?= (int) ($pagination['page'] - 1) * $pagination['perPage'] + $i + 1 ?></td>
                            <td><a href="/startups/<?= (int) $row['id'] ?>" class="fw-semibold text-decoration-none"><?= e($row['name']) ?></a></td>
                            <td><?= e($row['category']) ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height:8px"><div class="progress-bar" style="width: <?= (float) $row['score'] ?>%"></div></div>
                                    <span><?= e(number_format((float) $row['score'], 2, ',', '')) ?></span>
                                </div>
                            </td>
                            <td><span class="badge text-bg-primary"><?= e($row['rating']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pagination['pages'] > 1): ?>
            <nav class="mt-3" aria-label="Страницы">
                <ul class="pagination pagination-sm mb-0 flex-wrap">
                    <li class="page-item<?= $pagination['page'] <= 1 ? ' disabled' : '' ?>">
                        <a class="page-link" href="<?= e($pageUrl($pagination['page'] - 1)) ?>">Назад</a>
                    </li>
                    <?php for ($p = 1; $p <= $pagination['pages']; $p++): ?>
                        <li class="page-item<?= $p === $pagination['page'] ? ' active' : '' ?>">
                            <a class="page-link" href="<?= e($pageUrl($p)) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item<?= $pagination['page'] >= $pagination['pages'] ? ' disabled' : '' ?>">
                        <a class="page-link" href="<?= e($pageUrl($pagination['page'] + 1)) ?>">Вперёд</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
