<h1 class="h3 mb-3">О системе</h1>
<div class="card p-3">
    <p>StartupScore оценивает инвестиционную привлекательность IT-стартапов методом взвешенных сумм: S = Σ(w · r), где w — вес критерия, r — нормализованное значение от 0 до 100. Критерий «Риски проекта» инвертируется: чем выше риск, тем ниже r.</p>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Критерий</th><th>Вес</th></tr></thead>
            <tbody>
            <?php foreach ($criteria as $c): ?>
                <tr><td><?= e($c->label()) ?></td><td><?= e(number_format($c->defaultWeight(), 2, ',', '')) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
