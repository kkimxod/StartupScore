<h1 class="h3 mb-1">Сравнение стартапов</h1>
<p class="text-secondary mb-3">Отметьте два или больше стартапа, чтобы сравнить их оценки по критериям.</p>

<div class="card p-3 mb-4">
    <form method="get" action="/compare">
        <div class="row g-2">
            <?php foreach ($all as $row): ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="ids[]" value="<?= (int) $row['id'] ?>"
                               id="s<?= (int) $row['id'] ?>"<?= in_array((int) $row['id'], array_map(static fn (array $r) => (int) $r['id'], $selected), true) ? ' checked' : '' ?>>
                        <label class="form-check-label" for="s<?= (int) $row['id'] ?>"><?= e($row['name']) ?> (<?= e($row['category']) ?>)</label>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <button class="btn btn-primary mt-3" type="submit">Сравнить</button>
    </form>
</div>

<?php if (count($selected) < 2): ?>
    <div class="alert alert-info">Выберите минимум два стартапа.</div>
<?php else: ?>
    <div class="card p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Показатель</th>
                        <?php foreach ($selected as $row): ?>
                            <th><?= e($row['name']) ?><br><span class="text-secondary small"><?= e($row['category']) ?></span></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($criteria as $c): ?>
                        <tr>
                            <td><?= e($c->label()) ?></td>
                            <?php foreach ($selected as $row): ?>
                                <td><?= e(number_format((float) $row[$c->value], 2, ',', '')) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="table-light fw-semibold">
                        <td>Итоговый балл</td>
                        <?php foreach ($selected as $row): ?>
                            <td><?= e(number_format((float) $row['score'], 2, ',', '')) ?> (<?= e($row['rating']) ?>)</td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
