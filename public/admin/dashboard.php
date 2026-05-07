<?php
// public/admin/dashboard.php — Admin Overview Dashboard

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

requireAdmin();
$pageTitle = 'Dashboard';
$pdo       = db();
$uid       = (int)$_SESSION['user_id'];

// ── Stats ────────────────────────────────────────────────────
$totalUsers   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$totalAdmins  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
$totalPreds   = (int)$pdo->query("SELECT COUNT(*) FROM predictions")->fetchColumn();
$disorderPreds= (int)$pdo->query("SELECT COUNT(*) FROM predictions WHERE prediction_result != 'None'")->fetchColumn();
$todayPreds   = (int)$pdo->query("SELECT COUNT(*) FROM predictions WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$newUsersWeek = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(),INTERVAL 7 DAY)")->fetchColumn();

// ── Disorder distribution ────────────────────────────────────
$distStmt = $pdo->query("SELECT prediction_result, COUNT(*) as cnt FROM predictions GROUP BY prediction_result");
$dist = $distStmt->fetchAll();

// ── Daily predictions last 14 days ──────────────────────────
$trendStmt = $pdo->query(
    "SELECT DATE(created_at) as d, COUNT(*) as cnt
     FROM predictions
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
     GROUP BY DATE(created_at)
     ORDER BY d"
);
$trendRows = $trendStmt->fetchAll();

// ── Stress level distribution ────────────────────────────────
$stressStmt = $pdo->query(
    "SELECT stress_level, COUNT(*) as cnt FROM predictions GROUP BY stress_level ORDER BY stress_level"
);
$stressRows = $stressStmt->fetchAll();

// ── Recent activity ──────────────────────────────────────────
$recentLogs = $pdo->query(
    "SELECT al.action, al.created_at, al.ip_address, u.name, u.email
     FROM activity_logs al
     JOIN users u ON u.id = al.user_id
     ORDER BY al.created_at DESC LIMIT 15"
)->fetchAll();

// ── Recent predictions ───────────────────────────────────────
$recentPreds = $pdo->query(
    "SELECT p.*, u.name as user_name
     FROM predictions p JOIN users u ON u.id=p.user_id
     ORDER BY p.created_at DESC LIMIT 8"
)->fetchAll();

// JSON for charts
$distLabels  = json_encode(array_column($dist, 'prediction_result'));
$distCounts  = json_encode(array_column($dist, 'cnt'));
$trendDates  = json_encode(array_column($trendRows, 'd'));
$trendCounts = json_encode(array_column($trendRows, 'cnt'));
$stressLabels= json_encode(array_map(fn($r)=>'Level '.$r['stress_level'], $stressRows));
$stressCounts= json_encode(array_column($stressRows, 'cnt'));

function logDotClass(string $action): string {
    $a = strtolower($action);
    if (str_contains($a, 'logged in'))  return 'login';
    if (str_contains($a, 'logged out')) return 'logout';
    if (str_contains($a, 'prediction')) return 'predict';
    return 'other';
}
function resultBadgeHtml(string $r): string {
    $map = ['None'=>'badge--none','Sleep Apnea'=>'badge--apnea','Insomnia'=>'badge--insomnia'];
    $cls = $map[$r] ?? 'badge--none';
    return "<span class=\"badge badge--sm $cls\">".htmlspecialchars($r,ENT_QUOTES,'UTF-8')."</span>";
}

include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="page-header">
    <div class="page-header-text">
        <h1>Admin Dashboard</h1>
        <p>System overview — <?= date('F j, Y') ?></p>
    </div>
    <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn--primary btn--sm">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM22 11l-4-4-4 4M18 7v9"/></svg>
        Manage Users
    </a>
</div>

<!-- Stat Cards -->
<div class="stats-grid" style="grid-template-columns:repeat(auto-fill,minmax(170px,1fr))">
    <div class="stat-card stat-card--blue">
        <span class="stat-label">Registered Users</span>
        <span class="stat-value"><?= $totalUsers ?></span>
        <span class="stat-sub">+<?= $newUsersWeek ?> this week</span>
    </div>
    <div class="stat-card stat-card--blue">
        <span class="stat-label">Total Admins</span>
        <span class="stat-value"><?= $totalAdmins ?></span>
        <span class="stat-sub">With admin role</span>
    </div>
    <div class="stat-card stat-card--green">
        <span class="stat-label">Total Predictions</span>
        <span class="stat-value"><?= number_format($totalPreds) ?></span>
        <span class="stat-sub"><?= $todayPreds ?> today</span>
    </div>
    <div class="stat-card stat-card--red">
        <span class="stat-label">Disorders Detected</span>
        <span class="stat-value"><?= number_format($disorderPreds) ?></span>
        <span class="stat-sub"><?= $totalPreds > 0 ? round(($disorderPreds/$totalPreds)*100) : 0 ?>% of predictions</span>
    </div>
    <div class="stat-card stat-card--amber">
        <span class="stat-label">Today's Predictions</span>
        <span class="stat-value"><?= $todayPreds ?></span>
        <span class="stat-sub">Submitted today</span>
    </div>
</div>

<!-- Charts Row -->
<div class="admin-charts">
    <!-- Disorder Distribution -->
    <div class="card">
        <div class="card-header">
            <div class="card-icon card-icon--red">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M21.21 15.89A10 10 0 118 2.83M22 12A10 10 0 0012 2v10z"/>
                </svg>
            </div>
            <h3>Disorder Distribution</h3>
        </div>
        <div class="card-body">
            <div class="chart-container" style="height:200px">
                <canvas id="donutChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Daily predictions trend -->
    <div class="card">
        <div class="card-header">
            <div class="card-icon card-icon--blue">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                </svg>
            </div>
            <h3>Daily Predictions (14 days)</h3>
        </div>
        <div class="card-body">
            <div class="chart-container" style="height:200px">
                <canvas id="dailyChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Stress distribution -->
    <div class="card">
        <div class="card-header">
            <div class="card-icon card-icon--amber">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M3 3v18h18M7 16l4-7 4 4 4-5"/>
                </svg>
            </div>
            <h3>Stress Level Distribution</h3>
        </div>
        <div class="card-body">
            <div class="chart-container" style="height:200px">
                <canvas id="stressChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent activity -->
    <div class="card">
        <div class="card-header">
            <div class="card-icon card-icon--teal">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>
                </svg>
            </div>
            <h3>Recent Activity</h3>
        </div>
        <div style="max-height:260px;overflow-y:auto">
            <?php if (empty($recentLogs)): ?>
            <div class="empty-state" style="padding:30px">
                <p>No activity logged yet.</p>
            </div>
            <?php else: ?>
            <?php foreach ($recentLogs as $log): ?>
            <div class="log-entry">
                <div class="log-dot log-dot--<?= logDotClass($log['action']) ?>"></div>
                <div>
                    <div class="log-action"><?= sanitize($log['action']) ?></div>
                    <div class="log-meta">
                        <?= sanitize($log['name']) ?> ·
                        <?= date('M j, H:i', strtotime($log['created_at'])) ?>
                        <?= $log['ip_address'] ? ' · '.$log['ip_address'] : '' ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Recent Predictions Table -->
<div class="card" style="margin-top:20px;animation:fadeUp .4s ease">
    <div class="card-header" style="justify-content:space-between">
        <div style="display:flex;align-items:center;gap:12px">
            <div class="card-icon card-icon--green">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/>
                    <rect x="9" y="3" width="6" height="4" rx="2"/>
                </svg>
            </div>
            <h3>Latest Predictions</h3>
        </div>
        <a href="<?= BASE_URL ?>/admin/predictions.php" class="btn btn--secondary btn--sm">View All</a>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>User</th>
                    <th>Age / Gender</th>
                    <th>Stress</th>
                    <th>Sleep Quality</th>
                    <th>BMI</th>
                    <th>Result</th>
                    <th>When</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($recentPreds)): ?>
                <tr><td colspan="7" style="text-align:center;color:var(--neutral-400);padding:24px">No predictions yet.</td></tr>
            <?php else: ?>
            <?php foreach ($recentPreds as $p): ?>
                <tr>
                    <td>
                        <div style="font-weight:600;font-size:.875rem"><?= sanitize($p['user_name']) ?></div>
                        <div style="font-size:.75rem;color:var(--neutral-400)"><?= sanitize($p['occupation']) ?></div>
                    </td>
                    <td class="mono"><?= (int)$p['age'] ?> / <?= sanitize($p['gender']) ?></td>
                    <td>
                        <span style="padding:2px 8px;border-radius:4px;font-weight:700;font-size:.8rem;
                              background:<?= (int)$p['stress_level']>=7?'var(--red-100)':((int)$p['stress_level']>=4?'var(--amber-100)':'var(--green-100)') ?>;
                              color:<?= (int)$p['stress_level']>=7?'var(--red-500)':((int)$p['stress_level']>=4?'var(--amber-500)':'var(--green-500)') ?>">
                            <?= (int)$p['stress_level'] ?>
                        </span>
                    </td>
                    <td class="mono"><?= (int)$p['quality_sleep'] ?>/10</td>
                    <td><?= sanitize($p['bmi_category']) ?></td>
                    <td><?= resultBadgeHtml($p['prediction_result']) ?></td>
                    <td style="font-size:.8rem;color:var(--neutral-400);white-space:nowrap">
                        <?= date('M j, H:i', strtotime($p['created_at'])) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const blue  = '#1976d2', red = '#e53935', amber = '#f57c00', green = '#2e7d32', purple = '#7b1fa2';

    // Donut
    const dCtx = document.getElementById('donutChart')?.getContext('2d');
    if (dCtx && <?= count($dist) ?> > 0) {
        new Chart(dCtx, {
            type: 'doughnut',
            data: {
                labels: <?= $distLabels ?>,
                datasets: [{ data: <?= $distCounts ?>, backgroundColor: [green, red, amber, purple], borderWidth: 3, borderColor: '#fff', hoverOffset: 5 }]
            },
            options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom', labels:{ padding:14, font:{size:12} } } }, cutout:'66%' }
        });
    }

    // Daily trend
    const tCtx = document.getElementById('dailyChart')?.getContext('2d');
    if (tCtx) {
        new Chart(tCtx, {
            type: 'bar',
            data: {
                labels: <?= $trendDates ?>,
                datasets: [{ label:'Predictions', data: <?= $trendCounts ?>, backgroundColor: blue+'33', borderColor: blue, borderWidth:2, borderRadius:4 }]
            },
            options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:{ x:{grid:{display:false},ticks:{font:{size:10}}}, y:{grid:{color:'#f3f4f6'},ticks:{font:{size:10}},min:0} } }
        });
    }

    // Stress bar
    const sCtx = document.getElementById('stressChart')?.getContext('2d');
    if (sCtx && <?= count($stressRows) ?> > 0) {
        new Chart(sCtx, {
            type: 'bar',
            data: {
                labels: <?= $stressLabels ?>,
                datasets: [{ label:'Count', data: <?= $stressCounts ?>,
                    backgroundColor: <?= $stressLabels ?>
                        .map((_,i,a) => {
                            const ratio = i/(a.length-1||1);
                            if(ratio>0.65) return '#e5393533';
                            if(ratio>0.35) return '#f57c0033';
                            return '#1976d233';
                        }),
                    borderColor: <?= $stressLabels ?>.map((_,i,a) => { const r=i/(a.length-1||1); return r>0.65?'#e53935':r>0.35?'#f57c00':'#1976d2'; }),
                    borderWidth:2, borderRadius:4 }]
            },
            options: { responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:{ x:{grid:{display:false},ticks:{font:{size:10}}}, y:{grid:{color:'#f3f4f6'},ticks:{font:{size:10}},min:0} } }
        });
    }
});
</script>

</main>
<script src="<?= BASE_URL ?>/js/main.js"></script>
</body></html>
