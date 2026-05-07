<?php
// public/pages/analytics.php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
requireLogin();

$pageTitle = 'Analytics';
$userId    = (int)$_SESSION['user_id'];
$pdo       = db();

// Distribution of predictions
$distStmt = $pdo->prepare(
    'SELECT prediction_result, COUNT(*) as cnt FROM predictions WHERE user_id=? GROUP BY prediction_result'
);
$distStmt->execute([$userId]);
$dist = $distStmt->fetchAll();

// Average stress over last 30 entries
$trendStmt = $pdo->prepare(
    'SELECT stress_level, quality_sleep, sleep_duration, created_at
     FROM predictions WHERE user_id=? ORDER BY id DESC LIMIT 30'
);
$trendStmt->execute([$userId]);
$trend = array_reverse($trendStmt->fetchAll());

// Averages
$avgStmt = $pdo->prepare(
    'SELECT AVG(stress_level) as avg_stress,
            AVG(quality_sleep) as avg_quality,
            AVG(sleep_duration) as avg_duration,
            AVG(heart_rate) as avg_hr,
            AVG(daily_steps) as avg_steps
     FROM predictions WHERE user_id=?'
);
$avgStmt->execute([$userId]);
$avgs = $avgStmt->fetch();

$distData   = json_encode(array_column($dist, 'cnt'));
$distLabels = json_encode(array_column($dist, 'prediction_result'));
$trendDates = json_encode(array_map(fn($r) => date('M j', strtotime($r['created_at'])), $trend));
$stressData = json_encode(array_column($trend, 'stress_level'));
$qualityData= json_encode(array_column($trend, 'quality_sleep'));
$durationData=json_encode(array_column($trend, 'sleep_duration'));

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-text">
        <h1>Analytics</h1>
        <p>Visual overview of your health trends and prediction patterns.</p>
    </div>
</div>

<!-- Averages -->
<div class="stats-grid" style="margin-bottom:24px">
    <div class="stat-card stat-card--amber">
        <span class="stat-label">Avg Stress</span>
        <span class="stat-value"><?= $avgs['avg_stress'] ? number_format($avgs['avg_stress'],1) : '—' ?></span>
        <span class="stat-sub">out of 10</span>
    </div>
    <div class="stat-card stat-card--blue">
        <span class="stat-label">Avg Sleep Quality</span>
        <span class="stat-value"><?= $avgs['avg_quality'] ? number_format($avgs['avg_quality'],1) : '—' ?></span>
        <span class="stat-sub">out of 10</span>
    </div>
    <div class="stat-card stat-card--green">
        <span class="stat-label">Avg Sleep Duration</span>
        <span class="stat-value"><?= $avgs['avg_duration'] ? number_format($avgs['avg_duration'],1) : '—' ?></span>
        <span class="stat-sub">hours/night</span>
    </div>
    <div class="stat-card stat-card--blue">
        <span class="stat-label">Avg Daily Steps</span>
        <span class="stat-value"><?= $avgs['avg_steps'] ? number_format($avgs['avg_steps']) : '—' ?></span>
        <span class="stat-sub">steps/day</span>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 2fr;gap:20px;flex-wrap:wrap" class="charts-layout">

    <!-- Donut Chart: Distribution -->
    <div class="card" style="animation:fadeUp .35s ease">
        <div class="card-header">
            <div class="card-icon card-icon--purple">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M21.21 15.89A10 10 0 118 2.83M22 12A10 10 0 0012 2v10z"/>
                </svg>
            </div>
            <h3>Prediction Distribution</h3>
        </div>
        <div class="card-body">
            <?php if (empty($dist)): ?>
            <div class="empty-state" style="padding:40px 0">
                <p>No data yet.</p>
            </div>
            <?php else: ?>
            <div class="chart-container" style="height:220px">
                <canvas id="donutChart"></canvas>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Line Chart: Stress & Quality Trend -->
    <div class="card" style="animation:fadeUp .4s ease">
        <div class="card-header">
            <div class="card-icon card-icon--teal">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                </svg>
            </div>
            <h3>Health Trend (Last 30 Entries)</h3>
        </div>
        <div class="card-body">
            <?php if (empty($trend)): ?>
            <div class="empty-state" style="padding:40px 0">
                <p>No trend data yet. Make more predictions!</p>
            </div>
            <?php else: ?>
            <div class="chart-container">
                <canvas id="trendChart"></canvas>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php if (!empty($trend)): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const blue   = '#1976d2';
    const amber  = '#f57c00';
    const green  = '#2e7d32';
    const red    = '#c62828';
    const purple = '#7b1fa2';

    // Donut
    const donutCtx = document.getElementById('donutChart')?.getContext('2d');
    if (donutCtx) {
        new Chart(donutCtx, {
            type: 'doughnut',
            data: {
                labels: <?= $distLabels ?>,
                datasets: [{
                    data: <?= $distData ?>,
                    backgroundColor: [green, red, amber, purple, blue],
                    borderWidth: 3,
                    borderColor: '#fff',
                    hoverOffset: 6,
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { padding: 16, font: { size: 12 } } } },
                cutout: '68%',
            }
        });
    }

    // Trend
    const trendCtx = document.getElementById('trendChart')?.getContext('2d');
    if (trendCtx) {
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: <?= $trendDates ?>,
                datasets: [
                    {
                        label: 'Stress Level',
                        data: <?= $stressData ?>,
                        borderColor: amber, backgroundColor: amber + '20',
                        fill: true, tension: .4, pointRadius: 3,
                    },
                    {
                        label: 'Sleep Quality',
                        data: <?= $qualityData ?>,
                        borderColor: blue, backgroundColor: blue + '15',
                        fill: true, tension: .4, pointRadius: 3,
                    },
                    {
                        label: 'Sleep Duration (h)',
                        data: <?= $durationData ?>,
                        borderColor: green, backgroundColor: green + '10',
                        fill: false, tension: .4, pointRadius: 3,
                    },
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'top', labels: { padding: 16, font: { size: 12 } } } },
                scales: {
                    x: { grid: { color: '#f3f4f6' }, ticks: { font: { size: 11 } } },
                    y: { grid: { color: '#f3f4f6' }, ticks: { font: { size: 11 } }, min: 0 },
                }
            }
        });
    }
});
</script>
<?php endif; ?>

<style>
@media (max-width: 760px) { .charts-layout { grid-template-columns: 1fr !important; } }
</style>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
