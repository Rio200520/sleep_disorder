<?php
// public/admin/logs.php — Activity Log Viewer

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

requireAdmin();
$pageTitle = 'Activity Logs';
$pdo       = db();

// ── Clear logs ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_logs'])) {
    $days = max(1, (int)($_POST['older_than'] ?? 30));
    $pdo->prepare('DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)')
        ->execute([$days]);
    setFlash('success', "Logs older than {$days} days cleared.");
    header('Location: logs.php'); exit;
}

// ── Filters ──────────────────────────────────────────────────
$search   = trim($_GET['search']   ?? '');
$action   = trim($_GET['action']   ?? '');
$dateFrom = $_GET['date_from']     ?? '';
$dateTo   = $_GET['date_to']       ?? '';
$page     = max(1,(int)($_GET['page'] ?? 1));
$perPage  = 20;
$offset   = ($page-1)*$perPage;

$where  = [];
$params = [];
if ($search)   { $where[]='(u.name LIKE ? OR u.email LIKE ? OR al.action LIKE ?)'; $params[]="%$search%"; $params[]="%$search%"; $params[]="%$search%"; }
if ($action)   { $where[]='al.action LIKE ?'; $params[]="%$action%"; }
if ($dateFrom) { $where[]='DATE(al.created_at)>=?'; $params[]=$dateFrom; }
if ($dateTo)   { $where[]='DATE(al.created_at)<=?'; $params[]=$dateTo; }
$whereSQL = $where ? 'WHERE '.implode(' AND ',$where) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM activity_logs al JOIN users u ON u.id=al.user_id $whereSQL");
$countStmt->execute($params);
$total      = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($total/$perPage);

$stmt = $pdo->prepare(
    "SELECT al.*, u.name, u.email, u.role
     FROM activity_logs al
     JOIN users u ON u.id=al.user_id
     $whereSQL
     ORDER BY al.created_at DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Quick summary stats
$todayCount = (int)$pdo->query("SELECT COUNT(*) FROM activity_logs WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$loginCount = (int)$pdo->query("SELECT COUNT(*) FROM activity_logs WHERE action='Logged in' AND DATE(created_at)=CURDATE()")->fetchColumn();
$predCount  = (int)$pdo->query("SELECT COUNT(*) FROM activity_logs WHERE action LIKE '%Prediction%' AND DATE(created_at)=CURDATE()")->fetchColumn();

function logIcon(string $action): string {
    $a = strtolower($action);
    if (str_contains($a, 'logged in'))  return 'login';
    if (str_contains($a, 'logged out')) return 'logout';
    if (str_contains($a, 'prediction')) return 'predict';
    return 'other';
}
function logIconSvg(string $type): string {
    return match($type) {
        'login'  => '<path stroke-linecap="round" d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
        'logout' => '<path stroke-linecap="round" d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/>',
        'predict'=> '<path stroke-linecap="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/>',
        default  => '<circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 8v4M12 16h.01"/>',
    };
}

include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="page-header">
    <div class="page-header-text">
        <h1>Activity Logs</h1>
        <p>System-wide user activity tracking</p>
    </div>
    <!-- Clear logs form -->
    <form method="POST" onsubmit="return confirm('Clear old logs?')">
        <div style="display:flex;align-items:center;gap:8px">
            <select name="older_than" style="padding:7px 12px;border-radius:var(--radius-sm);border:1.5px solid var(--neutral-200);font-size:.85rem">
                <option value="7">7 days old</option>
                <option value="30" selected>30 days old</option>
                <option value="90">90 days old</option>
            </select>
            <button type="submit" name="clear_logs" class="btn btn--danger btn--sm">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
                Clear Old Logs
            </button>
        </div>
    </form>
</div>

<!-- Quick stats -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px">
    <div class="stat-card stat-card--blue">
        <span class="stat-label">Events Today</span>
        <span class="stat-value"><?= $todayCount ?></span>
        <span class="stat-sub">All activity</span>
    </div>
    <div class="stat-card stat-card--green">
        <span class="stat-label">Logins Today</span>
        <span class="stat-value"><?= $loginCount ?></span>
        <span class="stat-sub">Successful sessions</span>
    </div>
    <div class="stat-card stat-card--amber">
        <span class="stat-label">Predictions Today</span>
        <span class="stat-value"><?= $predCount ?></span>
        <span class="stat-sub">Form submissions</span>
    </div>
</div>

<div class="card" style="animation:fadeUp .3s ease">
    <!-- Filter Bar -->
    <form method="GET" class="filter-bar">
        <input type="text" name="search" value="<?= sanitize($search) ?>" placeholder="🔍 Search user or action…" style="flex:1;min-width:180px">
        <select name="action">
            <option value="">All Actions</option>
            <option value="Logged in"  <?= $action==='Logged in' ?'selected':'' ?>>Login</option>
            <option value="Logged out" <?= $action==='Logged out'?'selected':'' ?>>Logout</option>
            <option value="Prediction" <?= $action==='Prediction'?'selected':'' ?>>Prediction</option>
        </select>
        <input type="date" name="date_from" value="<?= sanitize($dateFrom) ?>" style="min-width:130px">
        <input type="date" name="date_to"   value="<?= sanitize($dateTo) ?>"   style="min-width:130px">
        <button type="submit" class="btn btn--primary btn--sm">Filter</button>
        <?php if ($search||$action||$dateFrom||$dateTo): ?>
        <a href="logs.php" class="btn btn--secondary btn--sm">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Type</th>
                    <th>User</th>
                    <th>Role</th>
                    <th>Action</th>
                    <th>IP Address</th>
                    <th>Date &amp; Time</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($logs)): ?>
                <tr><td colspan="6" style="text-align:center;color:var(--neutral-400);padding:28px">No log entries found.</td></tr>
            <?php else: ?>
            <?php foreach ($logs as $log): ?>
            <?php $type = logIcon($log['action']); ?>
                <tr>
                    <td>
                        <div class="card-icon card-icon--<?= match($type) { 'login'=>'blue','logout'=>'amber','predict'=>'green',default=>'purple' } ?>"
                             style="width:32px;height:32px;border-radius:8px">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px">
                                <?= logIconSvg($type) ?>
                            </svg>
                        </div>
                    </td>
                    <td>
                        <div style="font-weight:600;font-size:.875rem"><?= sanitize($log['name']) ?></div>
                        <div style="font-size:.73rem;color:var(--neutral-400)"><?= sanitize($log['email']) ?></div>
                    </td>
                    <td>
                        <span class="role-badge role-badge--<?= $log['role']==='admin'?'admin':'user' ?>">
                            <?= $log['role'] ?>
                        </span>
                    </td>
                    <td style="font-size:.875rem;color:var(--neutral-700)"><?= sanitize($log['action']) ?></td>
                    <td class="mono" style="font-size:.8rem;color:var(--neutral-400)"><?= sanitize($log['ip_address'] ?? '—') ?></td>
                    <td style="font-size:.8rem;color:var(--neutral-500);white-space:nowrap">
                        <?= date('M j, Y', strtotime($log['created_at'])) ?><br>
                        <span style="color:var(--neutral-400)"><?= date('H:i:s', strtotime($log['created_at'])) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="table-footer">
        <span class="table-info">
            Showing <?= $offset+1 ?>–<?= min($offset+$perPage,$total) ?> of <?= number_format($total) ?> log entries
        </span>
        <?php if ($totalPages > 1): ?>
        <?php $qs = http_build_query(array_filter(['search'=>$search,'action'=>$action,'date_from'=>$dateFrom,'date_to'=>$dateTo])); $qs=$qs?'&'.$qs:''; ?>
        <div class="pagination" style="padding:0">
            <?php if($page>1):?><a href="?page=<?=$page-1?><?=$qs?>" class="page-btn">‹</a><?php endif;?>
            <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++):?>
            <a href="?page=<?=$i?><?=$qs?>" class="page-btn <?=$i===$page?'active':''?>"><?=$i?></a>
            <?php endfor;?>
            <?php if($page<$totalPages):?><a href="?page=<?=$page+1?><?=$qs?>" class="page-btn">›</a><?php endif;?>
        </div>
        <?php endif; ?>
    </div>
</div>

</main>
<script src="<?= BASE_URL ?>/js/main.js"></script>
</body></html>
