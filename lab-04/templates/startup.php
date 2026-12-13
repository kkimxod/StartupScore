<a href="/" class="text-decoration-none">&larr; К рейтингу</a>
<div class="d-flex flex-wrap align-items-center gap-2 mt-2 mb-1">
    <h1 class="h3 mb-0"><?= e($startup['name']) ?></h1>
    <span class="badge <?= grade_class($calc['rating']) ?>"><?= e($calc['rating']) ?></span>
    <?php if ($startup['is_demo'] === 1): ?><span class="badge text-bg-light border">демо-данные</span><?php endif; ?>
</div>
<p class="text-secondary"><?= e($startup['category']) ?> · основан в <?= (int) $startup['founded_year'] ?> · <a href="<?= e($startup['website']) ?>" rel="noopener noreferrer"><?= e($startup['website']) ?></a></p>
<p><?= e($startup['description']) ?></p>
<?php if ($currentUser !== null): ?>
    <div class="d-flex gap-2 mb-3">
        <a class="btn btn-outline-primary btn-sm" href="/startups/<?= (int) $startup['id'] ?>/edit">Редактировать</a>
        <?php if ($isAdmin): ?>
            <form method="post" action="/startups/<?= (int) $startup['id'] ?>/delete" onsubmit="return confirm('Удалить стартап?')">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <button class="btn btn-outline-danger btn-sm" type="submit">Удалить</button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="card p-3">
    <h2 class="h5">Итоговый балл: <?= e(number_format((float) $calc['score'], 2, ',', ' ')) ?> из 100</h2>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Критерий</th><th>Значение</th><th>После нормализации</th><th>Вес</th><th>Вклад</th></tr></thead>
            <tbody>
            <?php foreach (\App\Domain\Criterion::cases() as $c): $d = $calc['details'][$c->value]; ?>
                <tr>
                    <td><?= e($c->label()) ?><?= $c->isInverse() ? ' <span class="text-secondary small">(чем выше, тем хуже)</span>' : '' ?></td>
                    <td><?= e(number_format($d['raw'], 0)) ?></td>
                    <td><?= e(number_format($d['normalized'], 0)) ?></td>
                    <td><?= e(number_format($d['weight'], 2, ',', '')) ?></td>
                    <td><?= e(number_format($d['contribution'], 2, ',', '')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
