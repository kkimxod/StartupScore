<a href="/" class="text-decoration-none">&larr; К рейтингу</a>
<h1 class="h3 mt-2 mb-3"><?= e($heading) ?></h1>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger" role="alert">Исправьте ошибки в форме: <?= count($errors) ?>.</div>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" class="card p-3 p-md-4" novalidate>
    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
    <div class="row g-3">
        <div class="col-12 col-md-6">
            <label for="name" class="form-label">Название</label>
            <input id="name" name="name" type="text" maxlength="150" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" value="<?= e((string) ($values['name'] ?? '')) ?>" required>
            <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
        </div>
        <div class="col-12 col-md-6">
            <label for="category_id" class="form-label">Категория</label>
            <select id="category_id" name="category_id" class="form-select<?= isset($errors['category_id']) ? ' is-invalid' : '' ?>" required>
                <option value="">Выберите...</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"<?= (string) ($values['category_id'] ?? '') === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['category_id'])): ?><div class="invalid-feedback"><?= e($errors['category_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-12">
            <label for="description" class="form-label">Описание</label>
            <textarea id="description" name="description" rows="3" maxlength="2000" class="form-control<?= isset($errors['description']) ? ' is-invalid' : '' ?>" required><?= e((string) ($values['description'] ?? '')) ?></textarea>
            <?php if (isset($errors['description'])): ?><div class="invalid-feedback"><?= e($errors['description']) ?></div><?php endif; ?>
        </div>
        <div class="col-6 col-md-3">
            <label for="founded_year" class="form-label">Год основания</label>
            <input id="founded_year" name="founded_year" type="number" class="form-control<?= isset($errors['founded_year']) ? ' is-invalid' : '' ?>" value="<?= e((string) ($values['founded_year'] ?? '')) ?>" required>
            <?php if (isset($errors['founded_year'])): ?><div class="invalid-feedback"><?= e($errors['founded_year']) ?></div><?php endif; ?>
        </div>
        <div class="col-12 col-md-9">
            <label for="website" class="form-label">Сайт</label>
            <input id="website" name="website" type="url" maxlength="255" class="form-control<?= isset($errors['website']) ? ' is-invalid' : '' ?>" value="<?= e((string) ($values['website'] ?? '')) ?>" required>
            <?php if (isset($errors['website'])): ?><div class="invalid-feedback"><?= e($errors['website']) ?></div><?php endif; ?>
        </div>
    </div>

    <h2 class="h5 mt-4">Оценки по критериям (0–100)</h2>
    <p class="text-secondary small">Для критерия «Риски проекта» высокое значение означает высокий риск, система учтёт это автоматически.</p>
    <div class="row g-3">
        <?php foreach (\App\Domain\Criterion::cases() as $c): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <label for="<?= e($c->value) ?>" class="form-label"><?= e($c->label()) ?> <span class="text-secondary small">(вес <?= e(number_format($c->defaultWeight(), 2, ',', '')) ?>)</span></label>
                <input id="<?= e($c->value) ?>" name="<?= e($c->value) ?>" type="number" min="0" max="100" step="any" class="form-control<?= isset($errors[$c->value]) ? ' is-invalid' : '' ?>" value="<?= e((string) ($values[$c->value] ?? '')) ?>" required>
                <?php if (isset($errors[$c->value])): ?><div class="invalid-feedback"><?= e($errors[$c->value]) ?></div><?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Сохранить' : 'Добавить' ?></button>
        <a class="btn btn-outline-secondary" href="/">Отмена</a>
    </div>
</form>
