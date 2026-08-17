<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$error = '';
$valid = false;
$user  = null;

if ($token !== '') {
    $stmt = db()->prepare('SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW() LIMIT 1');
    $stmt->execute([hash('sha256', $token)]);
    $user = $stmt->fetch();
    $valid = (bool)$user;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
    verifyCsrf();
    $pw  = (string)($_POST['password'] ?? '');
    $pw2 = (string)($_POST['password2'] ?? '');
    if (strlen($pw) < 8)      $error = 'Password must be at least 8 characters.';
    elseif ($pw !== $pw2)     $error = 'Passwords do not match.';
    else {
        db()->prepare('UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?')
            ->execute([password_hash($pw, PASSWORD_DEFAULT), $user['id']]);
        logActivity('auth.reset_completed', 'Password reset completed for user #' . $user['id']);
        redirect('login.php?reset=1');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Set new password — <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= e(baseUrl('assets/css/style.css')) ?>" rel="stylesheet">
<script>(function(){var s=localStorage.getItem('bms-theme')||'light';document.documentElement.setAttribute('data-bs-theme',s);})();</script>
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-brand">
            <img src="<?= e(baseUrl('assets/img/logo.svg')) ?>" alt="Bizora" style="width:42px;height:42px;">
            <div>
                <div class="fw-bold" style="color:#fff">Bizora</div>
                <div class="small" style="color:rgba(255,255,255,.6)">Business Management System</div>
            </div>
        </div>
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h5 mb-4">Choose a new password</h1>
                <?php if (!$valid): ?>
                    <div class="alert alert-danger py-2">This reset link is invalid or has expired.</div>
                    <a href="<?= e(baseUrl('forgot_password.php')) ?>" class="btn btn-primary w-100">Request a new link</a>
                <?php else: ?>
                    <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
                    <form method="post">
                        <?= csrfField() ?>
                        <input type="hidden" name="token" value="<?= e($token) ?>">
                        <div class="mb-3">
                            <label class="form-label">New password (min 8 chars)</label>
                            <input type="password" class="form-control" name="password" required minlength="8">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm new password</label>
                            <input type="password" class="form-control" name="password2" required minlength="8">
                        </div>
                        <button class="btn btn-primary w-100" type="submit">Update password</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>
