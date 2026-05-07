<?php
// public/admin/predictions.php — All Predictions Monitor

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

requireAdmin();
$pageTitle = 'Predictions';
$pdo       = db();

// ── Delete prediction ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_pred'])) {
    $pid = (int)($_POST['pred_id'] ?? 0);
    if ($pid) {
        $pdo->prepare('DELETE FROM predictions WHERE id=?')->execute([$pid]);
        setFlash('success', 'Prediction deleted.');
    }
    header('Location: predictions.php'.(isset($_SERVER['QUERY_STRING'])&&$_SERVER['QUERY_STRING']?'?'.$_SERVER['QUERY_STRING']:'')); exit;
}

// ── Bulk delete ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_delete'])) {
    $ids = array_filter(array_map('intval', $_POST['selected_ids'] ?? []));
    if ($ids) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $pdo->prepare("DELETE FROM predictions WHERE id IN ($placeholders)")->execute($ids);
        setFlash('success', count($ids).' prediction(s) deleted.');
    }
    header('Location: predictions.php'); exit;
}

// ── Export CSV ───────────────────────────────────────────────
if (isset($_GET['export'])) {
    $rows = $pdo->query(
        "SELECT u.name as user_name, u.email, p.*
         FROM predictions p JOIN users u ON u.id=p.user_id
         ORDER BY p.created_at DESC"
    )->fetchAll();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="predictions_'.date('Ymd').'.csv"');
    $f = fopen('php://output','w');
    fprintf($f, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($f,['User','Email','Gender','Age','Occupation','Sleep Dur.','Sleep Quality','Activity','Stress','BMI','Blood Pressure','Heart Rate','Daily Steps','Result','Confidence','Date']);
    foreach ($rows as $r) fputcsv($f,[
        $r['user_name'],$r['email'],$r['gender'],$r['age'],$r['occupation'],
        $r['sleep_duration'],$r['quality_sleep'],$r['physical_activity'],$r['stress_level'],
        $r['bmi_category'],$r['blood_pressure'],$r['heart_rate'],$r['daily_steps'],
        $r['prediction_result'],$r['confidence'],$r['created_at']
    ]);
    fclose($f); exit;
}

// ── Filters ──────────────────────────────────────────────────
$search    = trim($_GET['search']   ?? '');
$disorder  = $_GET['disorder']      ?? '';
$stress    = (int)($_GET['stress']  ?? 0);
$dateFrom  = $_GET['date_from']     ?? '';
$dateTo    = $_GET['date_to']       ?? '';
$page      = max(1,(int)($_GET['page'] ?? 1));
$perPage   = 15;
$offset    = ($page-1)*$perPage;

$where  = [];
$params = [];
if ($search)   { $where[]='(u.name LIKE ? OR u.email LIKE ? OR p.occupation LIKE ?)'; $params[]="%$search%"; $params[]="%$search%"; $params[]="%$search%"; }
if ($disorder) { $where[]='p.prediction_result=?'; $params[]=$disorder; }
if ($stress)   { $where[]='p.stress_level=?'; $params[]=$stress; }
if ($dateFrom) { $where[]='DATE(p.created_at)>=?'; $params[]=$dateFrom; }
if ($dateTo)   { $where[]='DATE(p.created_at)<=?'; $params[]=$dateTo; }
$whereSQL = $where ? 'WHERE '.implode(' AND ',$where) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM predictions p JOIN users u ON u.id=p.user_id $whereSQL");
$countStmt->execute($params);
$total      = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($total/$perPage);

$stmt = $pdo->prepare(
    "SELECT p.*, u.name as user_name, u.email as user_email
     FROM predictions p JOIN users u ON u.id=p.user_id
     $whereSQL
     ORDER BY p.created_at DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$preds = $stmt->fetchAll();

function badgeCls(string $r): string {
    return match($r) { 'Sleep Apnea'=>'badge--apnea', 'Insomnia'=>'badge--insomnia', default=>'badge--none' };
}

include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="page-header">
    <div class="page-header-text">
        <h1>All Predictions</h1>
        <p><?= number_format($total) ?> record<?= $total!==1?'s':'' ?> found</p>
    </div>
    <div class="btn-group">
        <a href="?export=1" class="btn btn--success btn--sm">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
            Export All CSV
        </a>
    </div>
</div>

<div class="card" style="animation:fadeUp .3s ease">
    <!-- Filter Bar -->
    <form method="GET" class="filter-bar">
        <input type="text" name="search" value="<?= sanitize($search) ?>" placeholder="🔍 Search user, email, occupation…" style="flex:1;min-width:180px">
        <select name="disorder">
            <option value="">All Results</option>
            <option value="None"        <?= $disorder==='None'       ?'selected':'' ?>>None</option>
            <option value="Insomnia"    <?= $disorder==='Insomnia'   ?'selected':'' ?>>Insomnia</option>
            <option value="Sleep Apnea" <?= $disorder==='Sleep Apnea'?'selected':'' ?>>Sleep Apnea</option>
        </select>
        <select name="stress">
            <option value="">Stress Level</option>
            <?php for($i=1;$i<=10;$i++): ?>
            <option value="<?=$i?>" <?=$stress===$i?'selected':''?>>Level <?=$i?></option>
            <?php endfor; ?>
        </select>
        <input type="date" name="date_from" value="<?= sanitize($dateFrom) ?>" title="From date" style="min-width:130px">
        <input type="date" name="date_to"   value="<?= sanitize($dateTo) ?>"   title="To date" style="min-width:130px">
        <button type="submit" class="btn btn--primary btn--sm">Filter</button>
        <?php if ($search||$disorder||$stress||$dateFrom||$dateTo): ?>
        <a href="predictions.php" class="btn btn--secondary btn--sm">Clear</a>
        <?php endif; ?>
    </form>

    <!-- Bulk delete form -->
    <form method="POST" id="bulkForm">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th><input type="checkbox" id="selectAll" title="Select all"></th>
                    <th>User</th>
                    <th>Age/Gender</th>
                    <th>Occupation</th>
                    <th>Sleep</th>
                    <th>Stress</th>
                    <th>BMI</th>
                    <th>BP</th>
                    <th>Steps</th>
                    <th>Result</th>
                    <th>Confidence</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($preds)): ?>
                <tr><td colspan="13" style="text-align:center;color:var(--neutral-400);padding:28px">No records found.</td></tr>
            <?php else: ?>
            <?php foreach ($preds as $p): ?>
                <tr>
                    <td><input type="checkbox" name="selected_ids[]" value="<?= $p['id'] ?>" class="row-check"></td>
                    <td>
                        <div style="font-weight:600;font-size:.85rem"><?= sanitize($p['user_name']) ?></div>
                        <div style="font-size:.73rem;color:var(--neutral-400)"><?= sanitize($p['user_email']) ?></div>
                    </td>
                    <td class="mono" style="font-size:.85rem"><?= (int)$p['age'] ?> / <?= sanitize($p['gender'][0]) ?></td>
                    <td style="font-size:.85rem;max-width:100px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= sanitize($p['occupation']) ?>">
                        <?= sanitize($p['occupation']) ?>
                    </td>
                    <td class="mono" style="font-size:.8rem"><?= number_format((float)$p['sleep_duration'],1) ?>h / <?= (int)$p['quality_sleep'] ?></td>
                    <td>
                        <span style="padding:2px 8px;border-radius:4px;font-weight:700;font-size:.78rem;
                              background:<?= (int)$p['stress_level']>=7?'var(--red-100)':((int)$p['stress_level']>=4?'var(--amber-100)':'var(--green-100)') ?>;
                              color:<?= (int)$p['stress_level']>=7?'var(--red-500)':((int)$p['stress_level']>=4?'var(--amber-500)':'var(--green-500)') ?>">
                            <?= (int)$p['stress_level'] ?>
                        </span>
                    </td>
                    <td style="font-size:.82rem"><?= sanitize($p['bmi_category']) ?></td>
                    <td class="mono" style="font-size:.8rem"><?= sanitize($p['blood_pressure']) ?></td>
                    <td class="mono" style="font-size:.8rem"><?= number_format((int)$p['daily_steps']) ?></td>
                    <td><span class="badge badge--sm <?= badgeCls($p['prediction_result']) ?>"><?= sanitize($p['prediction_result']) ?></span></td>
                    <td class="mono" style="font-size:.8rem"><?= $p['confidence'] ? round($p['confidence']).'%' : '—' ?></td>
                    <td style="font-size:.78rem;color:var(--neutral-400);white-space:nowrap"><?= date('M j, Y H:i', strtotime($p['created_at'])) ?></td>
                    <td>
                        <button type="button"
                                class="icon-btn icon-btn--delete"
                                title="Delete"
                                onclick="deletePred(<?= $p['id'] ?>)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Table Footer -->
    <div class="table-footer">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <span class="table-info">
                <?= $offset+1 ?>–<?= min($offset+$perPage,$total) ?> of <?= number_format($total) ?>
            </span>
            <?php if (!empty($preds)): ?>
            <button type="submit" name="bulk_delete" class="btn btn--danger btn--sm"
                    onclick="return confirm('Delete all selected predictions?')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
                Delete Selected
            </button>
            <?php endif; ?>
        </div>
        <?php if ($totalPages > 1): ?>
        <?php
        $qs = http_build_query(array_filter(['search'=>$search,'disorder'=>$disorder,'stress'=>$stress?:"$stress",'date_from'=>$dateFrom,'date_to'=>$dateTo]));
        $qs = $qs ? '&'.$qs : '';
        ?>
        <div class="pagination" style="padding:0">
            <?php if ($page>1): ?><a href="?page=<?=$page-1?><?=$qs?>" class="page-btn">‹</a><?php endif; ?>
            <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?>
            <a href="?page=<?=$i?><?=$qs?>" class="page-btn <?=$i===$page?'active':''?>"><?=$i?></a>
            <?php endfor; ?>
            <?php if ($page<$totalPages): ?><a href="?page=<?=$page+1?><?=$qs?>" class="page-btn">›</a><?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    </form>
</div>

<!-- Hidden single-delete form -->
<form method="POST" id="singleDeleteForm" style="display:none">
    <input type="hidden" name="pred_id" id="deletePredId">
    <input type="hidden" name="delete_pred" value="1">
</form>

<script>
// Select all checkbox
document.getElementById('selectAll')?.addEventListener('change', function() {
    document.querySelectorAll('.row-check').forEach(cb => cb.checked = this.checked);
});

// Single delete
function deletePred(id) {
    if (!confirm('Delete this prediction permanently?')) return;
    document.getElementById('deletePredId').value = id;
    document.getElementById('singleDeleteForm').submit();
}

// Sidebar / flash (reuse main.js logic)
</script>

</main>
<script src="<?= BASE_URL ?>/js/main.js"></script>
</body></html>
