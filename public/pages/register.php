<?php
// public/pages/register.php

require_once __DIR__ . '/../../includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$errors = [];
$name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']     ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm  = trim($_POST['confirm']  ?? '');

    if (!$name || !$email || !$password || !$confirm) {
        $errors[] = 'All fields are required.';
    } elseif (strlen($name) < 2) {
        $errors[] = 'Name must be at least 2 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    } else {
        $result = registerUser($name, $email, $password);
        if ($result['success']) {
            setFlash('success', $result['message']);
            header('Location: ' . BASE_URL . '/pages/login.php');
            exit;
        } else {
            $errors[] = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account — SleepGuard AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/main.css">
    <script src="<?= BASE_URL ?>/js/main.js" defer></script>
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-logo">
            <div class="auth-logo-icon">
                <svg viewBox="0 0 40 40" fill="none"><circle cx="20" cy="20" r="18" stroke="currentColor" stroke-width="2.5"/><path d="M12 20c0-4.4 3.6-8 8-8s8 3.6 8 8" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/><circle cx="20" cy="20" r="3" fill="currentColor"/></svg>
            </div>
            <span class="auth-logo-name">Sleep Disorder</span>
        </div>

        <h1>Create Account</h1>
        <br>

        <?php if ($errors): ?>
        <div class="flash flash--error">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 8v4M12 16h.01"/></svg>
            <span><?= sanitize(implode(' ', $errors)) ?></span>
        </div>
        <?php endif; ?>

        <form class="auth-form" method="POST" action="" novalidate>
            <div class="form-group">
                <label for="name">Full name <span class="required">*</span></label>
                <input type="text" id="name" name="name" value="<?= sanitize($name) ?>"
                       placeholder="FName" autocomplete="name" required>
            </div>
            <div class="form-group">
                <label for="email">Email address <span class="required">*</span></label>
                <input type="email" id="email" name="email" value="<?= sanitize($email) ?>"
                       placeholder="email" autocomplete="email" required>
            </div>
            <div class="form-group">
                <label for="password">Password <span class="required">*</span></label>
                <input type="password" id="password" name="password"
                       placeholder="Password" autocomplete="new-password" required>
                <div style="margin-top:6px">
                    <div style="height:5px;background:var(--neutral-200);border-radius:3px;overflow:hidden">
                        <div id="pwStrengthBar" style="height:100%;width:0;border-radius:3px;transition:all .3s"></div>
                    </div>
                    <span id="pwStrengthLabel" style="font-size:.75rem;color:var(--neutral-400)"></span>
                </div>
            </div>
            <div class="form-group">
                <label for="confirm">Confirm password <span class="required">*</span></label>
                <input type="password" id="confirm" name="confirm"
                       placeholder="Confirm password" autocomplete="new-password" required>
            </div>
            <button type="submit" class="btn btn--primary btn--lg" style="width:100%;justify-content:center">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M12 7a4 4 0 100 8 4 4 0 000-8zM19 8v6M22 11h-6"/></svg>
                Create Account
            </button>
        </form>

        <p class="auth-link">Already have an account? <a href="<?= BASE_URL ?>/pages/login.php">Sign in →</a></p>
    </div>
</div>
</body>
</html>
