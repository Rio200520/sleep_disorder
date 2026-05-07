<?php
// public/pages/history.php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/predictor.php';
requireLogin();

$pageTitle = 'Prediction History';
$userId    = (int)$_SESSION['user_id'];
$page      = max(1, (int)($_GET['page'] ?? 1));
$result    = getUserHistory($userId, $page, 12);
$rows      = $result['data'];
$totalPages= $result['pages'];
$total     = $result['total'];

function badgeClass(string $p): string {
    return match($p) {
        'Sleep Apnea' => 'badge--apnea',
        'Insomnia'    => 'badge--insomnia',
        default       => 'badge--none',
    };
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="page-header-text">
        <h1>Prediction History</h1>
        <p><?= $total ?> total record<?= $total !== 1 ? 's' : '' ?> found</p>
    </div>
    <div class="btn-group">
        <?php if ($total > 0): ?>
        <a href="<?= BASE_URL ?>/pages/export.php" class="btn btn--success btn--sm">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/>
            </svg>
            Export CSV
        </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/pages/dashboard.php" class="btn btn--primary btn--sm">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M12 5v14M5 12l7-7 7 7"/>
            </svg>
            New Prediction
        </a>
    </div>
</div>

<div class="card" style="animation:fadeUp .35s ease">
    <?php if (empty($rows)): ?>
    <div class="empty-state">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
        </svg>
        <h3>No predictions yet</h3>
        <p>Go to the dashboard and run your first sleep assessment!</p>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date / Time</th>
                    <th>Gender</th>
                    <th>Age</th>
                    <th>Occupation</th>
                    <th>Sleep Dur.</th>
                    <th>Quality</th>
                    <th>Stress</th>
                    <th>Activity</th>
                    <th>BMI</th>
                    <th>BP</th>
                    <th>HR</th>
                    <th>Steps</th>
                    <th>Result</th>
                    <th>Confidence</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $i => $row): ?>
                <tr>
                    <td class="mono" style="color:var(--neutral-400)"><?= ($page-1)*12 + $i + 1 ?></td>
                    <td class="mono" style="white-space:nowrap;font-size:.8rem">
                        <?= date('M j, Y', strtotime($row['created_at'])) ?><br>
                        <span style="color:var(--neutral-400)"><?= date('H:i', strtotime($row['created_at'])) ?></span>
                    </td>
                    <td><?= sanitize($row['gender']) ?></td>
                    <td class="mono"><?= (int)$row['age'] ?></td>
                    <td><?= sanitize($row['occupation']) ?></td>
                    <td class="mono"><?= number_format((float)$row['sleep_duration'],1) ?> h</td>
                    <td>
                        <span style="display:inline-block;min-width:24px;text-align:center;
                              background:<?= (int)$row['quality_sleep']>=7?'var(--green-100)':((int)$row['quality_sleep']>=4?'var(--amber-100)':'var(--red-100)') ?>;
                              color:<?= (int)$row['quality_sleep']>=7?'var(--green-500)':((int)$row['quality_sleep']>=4?'var(--amber-500)':'var(--red-500)') ?>;
                              padding:2px 8px;border-radius:4px;font-weight:700;font-size:.8rem">
                            <?= (int)$row['quality_sleep'] ?>
                        </span>
                    </td>
                    <td>
                        <span style="display:inline-block;min-width:24px;text-align:center;
                              background:<?= (int)$row['stress_level']>=7?'var(--red-100)':((int)$row['stress_level']>=4?'var(--amber-100)':'var(--green-100)') ?>;
                              color:<?= (int)$row['stress_level']>=7?'var(--red-500)':((int)$row['stress_level']>=4?'var(--amber-500)':'var(--green-500)') ?>;
                              padding:2px 8px;border-radius:4px;font-weight:700;font-size:.8rem">
                            <?= (int)$row['stress_level'] ?>
                        </span>
                    </td>
                    <td class="mono"><?= (int)$row['physical_activity'] ?></td>
                    <td><?= sanitize($row['bmi_category']) ?></td>
                    <td class="mono" style="white-space:nowrap"><?= sanitize($row['blood_pressure']) ?></td>
                    <td class="mono"><?= (int)$row['heart_rate'] ?></td>
                    <td class="mono"><?= number_format((int)$row['daily_steps']) ?></td>
                    <td>
                        <span class="badge badge--sm <?= badgeClass($row['prediction_result']) ?>">
                            <?= sanitize($row['prediction_result']) ?>
                        </span>
                    </td>
                    <td class="mono"><?= $row['confidence'] ? round($row['confidence']).'%' : '—' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?= $page-1 ?>" class="page-btn">‹</a>
        <?php endif; ?>
        <?php for ($i = max(1,$page-2); $i <= min($totalPages,$page+2); $i++): ?>
            <a href="?page=<?= $i ?>" class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
            <a href="?page=<?= $page+1 ?>" class="page-btn">›</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
