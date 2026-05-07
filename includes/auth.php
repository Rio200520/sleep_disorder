<?php
// includes/auth.php  —  Authentication helpers (with role & activity log support)

require_once __DIR__ . '/db.php';

// ── Session Checks ───────────────────────────────────────────
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin(): bool {
    return isLoggedIn() && ($_SESSION['role'] ?? '') === 'admin';
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/pages/login.php');
        exit;
    }
}

function requireAdmin(): void {
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . '/pages/login.php');
        exit;
    }
}

// ── Current User ─────────────────────────────────────────────
function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    $stmt = db()->prepare('SELECT id, name, email, role, created_at FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

// ── Register ─────────────────────────────────────────────────
function registerUser(string $name, string $email, string $password, string $role = 'user'): array {
    $pdo = db();
    $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $check->execute([strtolower($email)]);
    if ($check->fetch()) {
        return ['success' => false, 'message' => 'Email is already registered.'];
    }
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
    $stmt->execute([trim($name), strtolower(trim($email)), $hash, $role]);
    return ['success' => true, 'message' => 'Account created! Please log in.'];
}

// ── Login (role-aware) ───────────────────────────────────────
function loginUser(string $email, string $password): array {
    $stmt = db()->prepare('SELECT id, name, password, role FROM users WHERE email = ?');
    $stmt->execute([strtolower(trim($email))]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['login_time']= time();

    logActivity((int)$user['id'], 'Logged in');

    return [
        'success'  => true,
        'message'  => 'Welcome back, ' . $user['name'] . '!',
        'role'     => $user['role'],
    ];
}

// ── Logout ───────────────────────────────────────────────────
function logoutUser(): void {
    if (isLoggedIn()) {
        logActivity((int)$_SESSION['user_id'], 'Logged out');
    }
    $_SESSION = [];
    session_destroy();
}

// ── Activity Logging ─────────────────────────────────────────
function logActivity(int $userId, string $action): void {
    try {
        $ip   = $_SERVER['REMOTE_ADDR'] ?? null;
        $stmt = db()->prepare(
            'INSERT INTO activity_logs (user_id, action, ip_address) VALUES (?, ?, ?)'
        );
        $stmt->execute([$userId, $action, $ip]);
    } catch (\Throwable) {
        // Silently fail if table not yet migrated
    }
}

// ── Flash Messages ───────────────────────────────────────────
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// ── Output Sanitization ──────────────────────────────────────
function sanitize(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}
