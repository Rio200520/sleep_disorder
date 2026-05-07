<?php
// includes/admin_header.php  —  Admin panel shared header

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

requireAdmin();

$user        = currentUser();
$flash       = getFlash();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

define('ADMIN_URL', BASE_URL . '/admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin — <?= sanitize($pageTitle ?? 'Dashboard') ?> · <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Syne:wght@700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/main.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js" defer></script>
</head>
<body class="admin-body">

<!-- ADMIN SIDEBAR -->
<aside class="sidebar admin-sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon admin-brand-icon">
            <svg viewBox="0 0 40 40" fill="none">
                <rect x="4" y="4" width="32" height="32" rx="6" stroke="currentColor" stroke-width="2.5"/>
                <path d="M13 20h4l3-7 4 14 3-7h3" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <div class="brand-text">
            <span class="brand-name"><?= APP_NAME ?></span>
            <span class="brand-sub admin-badge-label">Admin Panel</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a href="<?= ADMIN_URL ?>/dashboard.php"
           class="nav-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
                <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
            </svg>
            <span>Dashboard</span>
        </a>
        <a href="<?= ADMIN_URL ?>/users.php"
           class="nav-item <?= $currentPage === 'users' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
            </svg>
            <span>Manage Users</span>
        </a>
        <a href="<?= ADMIN_URL ?>/predictions.php"
           class="nav-item <?= $currentPage === 'predictions' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                <path d="M9 12l2 2 4-4"/>
            </svg>
            <span>Predictions</span>
        </a>
        <a href="<?= ADMIN_URL ?>/logs.php"
           class="nav-item <?= $currentPage === 'logs' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
                <line x1="16" y1="13" x2="8" y2="13"/>
                <line x1="16" y1="17" x2="8" y2="17"/>
                <polyline points="10 9 9 9 8 9"/>
            </svg>
            <span>Activity Logs</span>
        </a>

        <div style="margin:12px 0 4px;padding:0 14px">
            <span style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:rgba(255,255,255,.2)">User Area</span>
        </div>
        <a href="<?= BASE_URL ?>/pages/dashboard.php" class="nav-item" target="_blank">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6M15 3h6v6M10 14L21 3"/>
            </svg>
            <span>User Dashboard</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar" style="background:var(--admin-accent)">
                <?= strtoupper(substr($user['name'] ?? 'A', 0, 1)) ?>
            </div>
            <div class="user-info">
                <span class="user-name"><?= sanitize($user['name'] ?? '') ?></span>
                <span class="user-email" style="color:var(--admin-accent-light)">Administrator</span>
            </div>
        </div>
        <a href="<?= ADMIN_URL ?>/create_admin.php"
           class="nav-item <?= $currentPage === 'create_admin' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM19 8v6M22 11h-6"/>
            </svg>
            <span>Create Admin</span>
        </a>
        <a href="<?= BASE_URL ?>/pages/logout.php" class="logout-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/>
            </svg>
            Sign Out
        </a>
    </div>
</aside>

<button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
    <span></span><span></span><span></span>
</button>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<main class="main-content">

<!-- Admin top bar -->
<div class="admin-topbar">
    <div class="admin-topbar-left">
        <span class="admin-topbar-badge">
            <svg viewBox="0 0 16 16" fill="currentColor" width="12" height="12"><path d="M8 1a2 2 0 012 2v4H6V3a2 2 0 012-2zm3 6V3a3 3 0 00-6 0v4a2 2 0 00-2 2v5a2 2 0 002 2h6a2 2 0 002-2V9a2 2 0 00-2-2z"/></svg>
            Admin Access
        </span>
        <span class="admin-topbar-page"><?= sanitize($pageTitle ?? 'Dashboard') ?></span>
    </div>
    <div class="admin-topbar-right">
        <span style="font-size:.8rem;color:var(--neutral-400)"><?= date('l, F j, Y') ?></span>
    </div>
</div>

<?php if ($flash): ?>
<div class="flash flash--<?= $flash['type'] ?>" id="flashMsg">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <?php if ($flash['type'] === 'success'): ?>
            <path stroke-linecap="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        <?php else: ?>
            <circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 8v4M12 16h.01"/>
        <?php endif; ?>
    </svg>
    <span><?= sanitize($flash['message']) ?></span>
    <button onclick="this.parentElement.remove()" class="flash-close">&times;</button>
</div>
<?php endif; ?>