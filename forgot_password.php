<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$sent = false;
$devLink = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = trim((string)($_POST['email'] ?? ''));

    $stmt = db()->prepare('SELECT id, name, username FROM users WHERE email = ? AND status = "active" LIMIT 1');
    $stmt->execute([$email]);
    $u = $stmt->fetch();

    if ($u) {
        $token = bin2hex(random_bytes(32));
        db()->prepare('UPDATE users SET reset_token = ?, reset_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?')
            ->execute([hash('sha256', $token), $u['id']]);

        $scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $resetUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
                  . rtrim(dirname($_SERVER['PHP_SELF'] ?? ''), '/\\')
                  . '/reset_password.php?token=' . $token;

        $subject = APP_NAME . ' — Password reset';
        $body    = "Hello {$u['name']},\n\nUse the link below to reset your password (valid 1 hour):\n\n$resetUrl\n\nIf you did not request this, ignore this email.";
        $headers = "From: no-reply@" . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $mailed  = @mail($email, $subject, $body, $headers);

        logActivity('auth.reset_requested', 'Password reset requested for: ' . $u['username']);
        /* Hosts without mail() (typical XAMPP/localhost) can't deliver the link.
           In local mode we show it on screen; in production we route it to an admin instead. */
        if (!$mailed) {
            if (APP_ENV === 'local') {
                $devLink = $resetUrl;
            } else {
                notifyPermission('users.edit', 'info', 'Password reset requested',
                    'Reset link for ' . $u['username'] . ' (mail not configured): ' . $resetUrl, null);
            }
        }
    }
    $sent = true; // never reveal whether the email exists
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Forgot password — <?= e(APP_NAME) ?></title>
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
                <h1 class="h5 mb-1">Reset your password</h1>
                <p class="text-muted small mb-4">Enter your account email and we will send you a reset link.</p>
                <?php if ($sent): ?>
                    <div class="alert alert-success py-2">If that email exists in our system, a reset link has been sent.</div>
                    <?php if ($devLink): ?>
                        <div class="alert alert-info py-2 small">
                            <strong>Mail server not detected.</strong> Since this install cannot send email
                            (typical on XAMPP/localhost), here is your reset link:<br>
                            <a href="<?= e($devLink) ?>"><?= e($devLink) ?></a>
                        </div>
                    <?php endif; ?>
                    <a href="<?= e(baseUrl('login.php')) ?>" class="btn btn-primary w-100">Back to sign in</a>
                <?php else: ?>
                    <form method="post">
                        <?= csrfField() ?>
                        <div class="mb-3">
                            <label class="form-label">Email address</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <button class="btn btn-primary w-100" type="submit">Send reset link</button>
                        <a href="<?= e(baseUrl('login.php')) ?>" class="btn btn-link w-100 mt-2">Back to sign in</a>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>
