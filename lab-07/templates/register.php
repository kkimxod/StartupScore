<div class="row justify-content-center">
    <div class="col-12 col-md-6 col-lg-5">
        <div class="card p-4">
            <h1 class="h4 mb-3">Регистрация</h1>

            <?php if ($errors !== []): ?>
                <div class="alert alert-danger" role="alert">Исправьте ошибки в форме.</div>
            <?php endif; ?>

            <form method="post" action="/register" novalidate>
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <div class="mb-3">
                    <label for="name" class="form-label">Имя</label>
                    <input id="name" name="name" type="text" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" value="<?= e((string) ($values['name'] ?? '')) ?>" required>
                    <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" name="email" type="email" class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" value="<?= e((string) ($values['email'] ?? '')) ?>" required>
                    <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Пароль (минимум 8 символов)</label>
                    <input id="password" name="password" type="password" class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>" required>
                    <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
                </div>
                <div class="mb-3">
                    <label for="password_confirm" class="form-label">Повторите пароль</label>
                    <input id="password_confirm" name="password_confirm" type="password" class="form-control<?= isset($errors['password_confirm']) ? ' is-invalid' : '' ?>" required>
                    <?php if (isset($errors['password_confirm'])): ?><div class="invalid-feedback"><?= e($errors['password_confirm']) ?></div><?php endif; ?>
                </div>
                <button class="btn btn-primary w-100" type="submit">Создать аккаунт</button>
            </form>

            <p class="text-secondary small mt-3 mb-0">Уже есть аккаунт? <a href="/login">Войдите</a>.</p>
        </div>
    </div>
</div>
