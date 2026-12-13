<div class="row justify-content-center">
    <div class="col-12 col-md-6 col-lg-5">
        <div class="card p-4">
            <h1 class="h4 mb-3">Вход</h1>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="/login" novalidate>
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" name="email" type="email" class="form-control" value="<?= e((string) ($values['email'] ?? '')) ?>" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Пароль</label>
                    <input id="password" name="password" type="password" class="form-control" required>
                </div>
                <button class="btn btn-primary w-100" type="submit">Войти</button>
            </form>

            <p class="text-secondary small mt-3 mb-0">Нет аккаунта? <a href="/register">Зарегистрируйтесь</a>.</p>
        </div>
    </div>
</div>
