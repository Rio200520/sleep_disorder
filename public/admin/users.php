<?php
// public/admin/users.php — User Management

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

requireAdmin();
$pageTitle = 'Manage Users';
$pdo       = db();
$adminId   = (int)$_SESSION['user_id'];

// ── Actions ──────────────────────────────────────────────────
// Delete user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $delId = (int)($_POST['user_id'] ?? 0);
    if ($delId && $delId !== $adminId) {
        $pdo->prepare('DELETE FROM users WHERE id=? AND role="user"')->execute([$delId]);
        setFlash('success', 'User deleted successfully.');
    } else {
        setFlash('error', 'Cannot delete yourself or an admin account.');
    }
    header('Location: users.php'); exit;
}

// Toggle active/deactivate (uses a soft-delete via role change to 'banned')
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_user'])) {
    $togId   = (int)($_POST['user_id'] ?? 0);
    $newRole = $_POST['new_role'] ?? 'user';
    if ($togId && $togId !== $adminId && in_array($newRole, ['user','banned'])) {
        $pdo->prepare('UPDATE users SET role=? WHERE id=?')->execute([$newRole, $togId]);
        setFlash('success', 'User status updated.');
    }
    header('Location: users.php'); exit;
}

// Export CSV
if (isset($_GET['export'])) {
    $rows = $pdo->query(
        "SELECT id,name,email,role,created_at,
                (SELECT COUNT(*) FROM predictions WHERE user_id=users.id) as predictions
         FROM users ORDER BY created_at DESC"
    )->fetchAll();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="users_'.date('Ymd').'.csv"');
    $f = fopen('php://output','w');
    fprintf($f, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($f,['ID','Name','Email','Role','Predictions','Registered']);
    foreach ($rows as $r) fputcsv($f,[$r['id'],$r['name'],$r['email'],$r['role'],$r['predictions'],$r['created_at']]);
    fclose($f); exit;
}

// ── Fetch ────────────────────────────────────────────────────
$search    = trim($_GET['search'] ?? '');
$roleFilter= $_GET['role'] ?? '';
$page      = max(1,(int)($_GET['page'] ?? 1));
$perPage   = 15;
$offset    = ($page-1)*$perPage;

$where  = [];
$params = [];
if ($search)     { $where[] = '(u.name LIKE ? OR u.email LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($roleFilter) { $where[] = 'u.role = ?'; $params[] = $roleFilter; }
$whereSQL = $where ? 'WHERE '.implode(' AND ',$where) : '';

$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM users u $whereSQL"
);
$countStmt->execute($params);
$total      = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($total/$perPage);

$stmt = $pdo->prepare(
    "SELECT u.id, u.name, u.email, u.role, u.created_at,
            COUNT(p.id) as predictions,
            MAX(p.created_at) as last_prediction
     FROM users u
     LEFT JOIN predictions p ON p.user_id = u.id
     $whereSQL
     GROUP BY u.id
     ORDER BY u.created_at DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$users = $stmt->fetchAll();

include __DIR__ . '/../../includes/admin_header.php';
?>

<div class="page-header">
    <div class="page-header-text">
        <h1>Manage Users</h1>
        <p><?= $total ?> registered account<?= $total!==1?'s':'' ?></p>
    </div>
    <div class="btn-group">
        <a href="?export=1<?= $search?"&search=".urlencode($search):'' ?>" class="btn btn--success btn--sm">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
            Export CSV
        </a>
    </div>
</div>

<div class="card" style="animation:fadeUp .3s ease">
    <!-- Filter Bar -->
    <form method="GET" class="filter-bar">
        <input type="text" name="search" value="<?= sanitize($search) ?>"
               placeholder="🔍  Search name or email…" style="flex:1;min-width:200px">
        <select name="role">
            <option value="">All Roles</option>
            <option value="user"   <?= $roleFilter==='user'  ?'selected':'' ?>>User</option>
            <option value="admin"  <?= $roleFilter==='admin' ?'selected':'' ?>>Admin</option>
            <option value="banned" <?= $roleFilter==='banned'?'selected':'' ?>>Banned</option>
        </select>
        <button type="submit" class="btn btn--primary btn--sm">Filter</button>
        <?php if ($search||$roleFilter): ?>
        <a href="users.php" class="btn btn--secondary btn--sm">Clear</a>
        <?php endif; ?>
    </form>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Predictions</th>
                    <th>Last Prediction</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="8" style="text-align:center;color:var(--neutral-400);padding:28px">No users found.</td></tr>
            <?php else: ?>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td class="mono" style="color:var(--neutral-400)">#<?= $u['id'] ?></td>
                    <td>
                        <div style="font-weight:600"><?= sanitize($u['name']) ?></div>
                    </td>
                    <td style="font-size:.85rem"><?= sanitize($u['email']) ?></td>
                    <td>
                        <?php $rc = $u['role']==='admin'?'admin':($u['role']==='banned'?'user':'user'); ?>
                        <span class="role-badge role-badge--<?= $u['role']==='admin'?'admin':'user' ?>"
                              style="<?= $u['role']==='banned'?'background:var(--red-100);color:var(--red-500)':'' ?>">
                            <?= $u['role']==='banned'?'⛔ Banned':($u['role']==='admin'?'⚙️ Admin':'👤 User') ?>
                        </span>
                    </td>
                    <td class="mono"><?= (int)$u['predictions'] ?></td>
                    <td style="font-size:.8rem;color:var(--neutral-400)">
                        <?= $u['last_prediction'] ? date('M j, Y', strtotime($u['last_prediction'])) : '—' ?>
                    </td>
                    <td style="font-size:.8rem;color:var(--neutral-500);white-space:nowrap">
                        <?= date('M j, Y', strtotime($u['created_at'])) ?>
                    </td>
                    <td>
                        <?php if ((int)$u['id'] !== $adminId && $u['role'] !== 'admin'): ?>
                        <div class="action-btns">
                            <!-- Toggle ban -->
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="user_id"  value="<?= $u['id'] ?>">
                                <input type="hidden" name="new_role" value="<?= $u['role']==='banned'?'user':'banned' ?>">
                                <button type="submit" name="toggle_user"
                                        class="icon-btn icon-btn--edit"
                                        title="<?= $u['role']==='banned'?'Reactivate':'Ban user' ?>"
                                        onclick="return confirm('<?= $u['role']==='banned'?'Reactivate':'Ban' ?> this user?')">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                                        <?php if ($u['role']==='banned'): ?>
                                        <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        <?php else: ?>
                                        <circle cx="12" cy="12" r="9"/><path d="M4.93 4.93l14.14 14.14"/>
                                        <?php endif; ?>
                                    </svg>
                                </button>
                            </form>
                            <!-- Delete -->
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <button type="submit" name="delete_user"
                                        class="icon-btn icon-btn--delete"
                                        title="Delete user"
                                        onclick="return confirm('Permanently delete <?= sanitize($u['name']) ?> and all their data?')">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                                        <path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>
                                        <path d="M10 11v6M14 11v6"/>
                                    </svg>
                                </button>
                            </form>
                        </div>
                        <?php else: ?>
                        <span style="font-size:.75rem;color:var(--neutral-300)">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Footer with pagination -->
    <div class="table-footer">
        <span class="table-info">
            Showing <?= $offset+1 ?>–<?= min($offset+$perPage,$total) ?> of <?= $total ?> users
        </span>
        <?php if ($totalPages > 1): ?>
        <div class="pagination" style="padding:0">
            <?php $qs = ($search ? '&search='.urlencode($search) : '').($roleFilter ? '&role='.urlencode($roleFilter) : ''); ?>
            <?php if ($page>1): ?><a href="?page=<?=$page-1?><?=$qs?>" class="page-btn">‹</a><?php endif; ?>
            <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?>
            <a href="?page=<?=$i?><?=$qs?>" class="page-btn <?=$i===$page?'active':''?>"><?=$i?></a>
            <?php endfor; ?>
            <?php if ($page<$totalPages): ?><a href="?page=<?=$page+1?><?=$qs?>" class="page-btn">›</a><?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

</main>
<script src="<?= BASE_URL ?>/js/main.js"></script>
</body></html>
