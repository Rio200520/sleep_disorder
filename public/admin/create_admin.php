<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
requireAdmin();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = trim($_POST['password'] ?? '');

    if (!$name || !$email || !$password) {
        $msg = ['type' => 'error', 'text' => 'All fields are required.'];
    } elseif (strlen($password) < 8) {
        $msg = ['type' => 'error', 'text' => 'Password must be at least 8 characters.'];
    } else {
        $result = registerUser($name, $email, $password, 'admin');
        $msg = ['type' => $result['success'] ? 'success' : 'error', 'text' => $result['message']];
    }
}
?>
<!DOCTYPE html>
<html><head>
<meta charset="UTF-8">
<title>Create Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600&family=Syne:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/css/main.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/css/admin.css">
</head><body>
<?php include __DIR__ . '/../../includes/admin_header.php'; ?>

<div class="page-header">
    <div class="page-header-text">
        <h1>Create New Admin</h1>
        <p>Add a new administrator account to the system.</p>
    </div>
    <a href="users.php" class="btn btn--secondary btn--sm">← Back to Users</a>
</div>

<?php if ($msg): ?>
<div class="flash flash--<?= $msg['type'] ?>">
    <span><?= sanitize($msg['text']) ?></span>
</div>
<?php endif; ?>

<div class="card" style="max-width:500px">
    <div class="card-header">
        <div class="card-icon card-icon--red">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM19 8v6M22 11h-6"/>
            </svg>
        </div>
        <h3>New Administrator</h3>
    </div>
    <div class="card-body">
        <form method="POST" class="auth-form">
            <div class="form-group">
                <label>Full Name <span class="required">*</span></label>
                <input type="text" name="name" placeholder="e.g. Dr. Maria Santos" required>
            </div>
            <div class="form-group">
                <label>Email Address <span class="required">*</span></label>
                <input type="email" name="email" placeholder="admin@example.com" required>
            </div>
            <div class="form-group">
                <label>Password <span class="required">*</span></label>
                <input type="password" name="password" placeholder="Min. 8 characters" required>
            </div>
            <button type="submit" class="btn btn--primary" style="width:100%;justify-content:center">
                Create Admin Account
            </button>
        </form>
    </div>
</div>

</main>
<script src="<?= BASE_URL ?>/js/main.js"></script>
</body></html>