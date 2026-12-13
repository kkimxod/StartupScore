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
    <div class="col-6 col-lg-3"><div class="card p-3"><div class="stat-label">Средний балл</div><div class="stat-value"><?= e(number_format((float) $stats['average'], 2, ',', ' ')) ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="card p-3"><div class="stat-label">Категорий</div><div class="stat-value"><?= (int) $stats['categories'] ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="card p-3"><div class="stat-label">Лидер рейтинга</div><div class="stat-value fs-5"><?= $stats['top'] === null ? '—' : e($stats['top']['name']) ?></div></div></div>
</div>

<div class="card p-3">
    <form method="get" action="/" class="row g-2 align-items-end mb-3">
        <div class="col-12 col-sm-6 col-md-4">
            <label for="category" class="form-label">Категория</label>
            <select id="category" name="category" class="form-select">
                <option value="">Все категории</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= e($c) ?>"<?= $c === $selected ? ' selected' : '' ?>><?= e($c) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto"><button class="btn btn-primary" type="submit">Применить</button></div>
        <div class="col-auto"><a class="btn btn-outline-secondary" href="/">Сбросить</a></div>
    </form>

    <?php if ($rows === []): ?>
        <p class="text-secondary mb-0">Нет стартапов. Проверьте, что выполнен импорт sql/seed.sql.</p>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>#</th><th>Стартап</th><th>Категория</th><th style="min-width:160px">Балл</th><th>Оценка</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $i => $r): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><a href="/startups/<?= (int) $r['id'] ?>" class="fw-semibold text-decoration-none"><?= e($r['name']) ?></a></td>
                    <td><?= e($r['category']) ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-grow-1" style="height:8px"><div class="progress-bar" style="width: <?= (float) $r['score'] ?>%"></div></div>
                            <span><?= e(number_format((float) $r['score'], 2, ',', ' ')) ?></span>
                        </div>
                    </td>
                    <td><span class="badge <?= grade_class($r['rating']) ?>"><?= e($r['rating']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
