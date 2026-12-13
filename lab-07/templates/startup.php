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

<div class="card p-3 mt-3" id="reviews">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h5 mb-0">Отзывы пользователей</h2>
        <?php if (($reviews ?? []) !== []): ?>
            <span class="badge text-bg-warning fs-6">★ <?= e(number_format((float) $reviewAverage, 1, ',', '')) ?> · <?= count($reviews) ?></span>
        <?php endif; ?>
    </div>

    <?php if ($currentUser !== null && ($canReview ?? false)): ?>
        <form method="post" action="/startups/<?= (int) $startup['id'] ?>/reviews" class="mt-3">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <div class="row g-2">
                <div class="col-12 col-sm-3">
                    <label for="rating" class="form-label">Оценка</label>
                    <select id="rating" name="rating" class="form-select">
                        <option value="5">5 — отлично</option>
                        <option value="4">4 — хорошо</option>
                        <option value="3">3 — средне</option>
                        <option value="2">2 — слабо</option>
                        <option value="1">1 — плохо</option>
                    </select>
                </div>
                <div class="col-12 col-sm-9">
                    <label for="text" class="form-label">Отзыв</label>
                    <textarea id="text" name="text" class="form-control" rows="3" minlength="10" maxlength="1000" required placeholder="Не меньше 10 символов"></textarea>
                </div>
            </div>
            <button class="btn btn-primary mt-2" type="submit">Опубликовать</button>
        </form>
    <?php elseif ($currentUser === null): ?>
        <p class="text-secondary mt-3 mb-0"><a href="/login">Войдите</a>, чтобы оставить отзыв.</p>
    <?php endif; ?>

    <?php if (($reviews ?? []) === []): ?>
        <p class="text-secondary mt-3 mb-0">Пока нет отзывов. Будьте первым.</p>
    <?php else: ?>
        <ul class="list-unstyled mt-3 mb-0">
            <?php foreach ($reviews as $r): ?>
                <li class="border-top py-3">
                    <div class="d-flex justify-content-between gap-2">
                        <strong><?= e($r->userName) ?></strong>
                        <span class="text-warning"><?= str_repeat('★', $r->rating) ?><span class="text-secondary"><?= str_repeat('☆', 5 - $r->rating) ?></span></span>
                    </div>
                    <div class="text-secondary small mb-1"><?= e($r->createdAt) ?></div>
                    <p class="mb-1"><?= e($r->excerpt()) ?></p>
                    <?php if ($currentUser !== null && (($currentUser['role'] ?? '') === 'admin' || (int) $currentUser['id'] === $r->userId)): ?>
                        <form method="post" action="/reviews/<?= (int) $r->id ?>/delete" onsubmit="return confirm('Удалить отзыв?')">
                            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                            <button class="btn btn-link btn-sm text-danger p-0" type="submit">Удалить</button>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
