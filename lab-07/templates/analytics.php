<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h1 class="h3 mb-1">Аналитика</h1>
        <p class="text-secondary mb-0">Сводные показатели по всем стартапам рейтинга.</p>
    </div>
    <a class="btn btn-outline-primary" href="/analytics/export.csv">Скачать CSV</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="card p-3"><div class="stat-label">Стартапов</div><div class="stat-value"><?= (int) $summary['count'] ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="card p-3"><div class="stat-label">Средний балл</div><div class="stat-value"><?= e(number_format($summary['average'], 2, ',', '')) ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="card p-3"><div class="stat-label">Лидер</div><div class="stat-value fs-5"><?= $summary['best'] !== null ? e($summary['best']['name']) : '—' ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="card p-3"><div class="stat-label">Последний в рейтинге</div><div class="stat-value fs-5"><?= $summary['worst'] !== null ? e($summary['worst']['name']) : '—' ?></div></div></div>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card p-3">
            <h2 class="h5 mb-3">Средний балл по категориям</h2>
            <canvas id="categoryChart" height="220"></canvas>
        </div>
    </div>
    <div class="col-12 col-lg-5">
        <div class="card p-3">
            <h2 class="h5 mb-3">Распределение оценок</h2>
            <canvas id="ratingChart" height="220"></canvas>
        </div>
    </div>
</div>

<div class="card p-3 mt-4">
    <h2 class="h5 mb-3">Средний балл по категориям</h2>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Категория</th><th>Стартапов</th><th>Средний балл</th></tr></thead>
            <tbody>
                <?php foreach ($categories as $c): ?>
                    <tr>
                        <td><?= e($c['category']) ?></td>
                        <td><?= (int) $c['count'] ?></td>
                        <td><?= e(number_format($c['average'], 2, ',', '')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card p-3 mt-4">
    <h2 class="h5 mb-3">Топ-5 стартапов</h2>
    <ol class="mb-0">
        <?php foreach ($top as $row): ?>
            <li class="mb-1">
                <a href="/startups/<?= (int) $row['id'] ?>"><?= e($row['name']) ?></a>
                — <?= e(number_format((float) $row['score'], 2, ',', '')) ?>
                (<?= e($row['rating']) ?>, <?= e($row['category']) ?>)
            </li>
        <?php endforeach; ?>
    </ol>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const catData = <?= json_encode($categories, JSON_UNESCAPED_UNICODE) ?>;
    const ratingData = <?= json_encode($distribution, JSON_UNESCAPED_UNICODE) ?>;

    new Chart(document.getElementById('categoryChart'), {
        type: 'bar',
        data: {
            labels: catData.map(c => c.category),
            datasets: [{ label: 'Средний балл', data: catData.map(c => c.average), backgroundColor: '#19a7ce' }]
        },
        options: { scales: { y: { beginAtZero: true, max: 100 } }, plugins: { legend: { display: false } } }
    });

    new Chart(document.getElementById('ratingChart'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(ratingData),
            datasets: [{ data: Object.values(ratingData), backgroundColor: ['#0b2447', '#19a7ce', '#6c8ebf', '#c9d6ea'] }]
        },
        options: { plugins: { legend: { position: 'bottom' } } }
    });
</script>
