<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['user_id'])) redirect('dashboard/index.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    /* very light brute-force throttling */
    $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0);
    if ($_SESSION['login_attempts'] >= 8) {
        sleep(2);
    }

    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $stmt = db()->prepare('SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.username = ? OR u.email = ? LIMIT 1');
    $stmt->execute([$username, $username]);
    $u = $stmt->fetch();

    $ok = false;
    if ($u && $u['status'] === 'active') {
        $stored = (string)$u['password'];
        if (str_starts_with($stored, '$')) {
            $ok = password_verify($password, $stored);
            if ($ok && password_needs_rehash($stored, PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET password = ? WHERE id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $u['id']]);
            }
        } else {
            /* One-time upgrade path for the seeded admin (plain seed -> bcrypt) */
            $ok = hash_equals($stored, $password);
            if ($ok) {
                db()->prepare('UPDATE users SET password = ? WHERE id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $u['id']]);
            }
        }
    }

    if ($ok) {
        $_SESSION['login_attempts'] = 0;
        session_regenerate_id(true);
        $_SESSION['user_id']       = (int)$u['id'];
        $_SESSION['role_name']     = $u['role_name'];
        $_SESSION['permissions']   = loadPermissions((int)$u['role_id']);
        $_SESSION['csrf_token']    = bin2hex(random_bytes(32));
        $_SESSION['last_activity'] = time();

        db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$u['id']]);
        logActivity('auth.login', 'User logged in: ' . $u['username']);
        redirect('dashboard/index.php');
    }

    $_SESSION['login_attempts']++;
    if ($u) logActivity('auth.login_failed', 'Failed login for username: ' . $username);
    $error = 'Invalid credentials or inactive account.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in — <?= e(APP_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(baseUrl('assets/css/style.css')) ?>?v=2" rel="stylesheet">
<script>(function(){document.documentElement.setAttribute('data-bs-theme','dark');})();</script>
</head>
<body>
<div class="auth-page">
    <div class="auth-shell">
        <!-- Brand / visual side -->
        <div class="auth-visual">
            <div>
                <div class="d-flex align-items-center gap-2 mb-4">
                    <img src="<?= e(baseUrl('assets/img/logo.svg')) ?>" alt="Bizora" style="width:44px;height:44px;">
                    <div>
                        <div class="fw-bold">Bizora</div>
                        <div class="small opacity-75">Business Management System</div>
                    </div>
                </div>
                <h3>Run your whole business from one dashboard.</h3>
                <p class="opacity-75 small mt-2">Sales, purchases, inventory, payments and reports — all in one secure system.</p>
                <div class="mt-3">
                    <div class="auth-feature"><i class="bi bi-receipt"></i> Professional invoices with automatic stock updates</div>
                    <div class="auth-feature"><i class="bi bi-graph-up-arrow"></i> Live profit &amp; loss, cash flow and sales charts</div>
                    <div class="auth-feature"><i class="bi bi-shield-lock"></i> Role-based access for your whole team</div>
                </div>
            </div>
            <div class="small opacity-75">v<?= e(APP_VERSION) ?> — PHP 8 · MySQL · Bootstrap 5 · Chart.js</div>
        </div>

        <!-- Form side -->
        <div class="auth-form-side">
            <h1 class="h4 fw-bold mb-1">Welcome back</h1>
            <p class="text-muted small mb-4">Sign in to your account to continue</p>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
            <?php endif; ?>
            <?php if (isset($_GET['timeout'])): ?>
                <div class="alert alert-warning py-2 small">Your session expired. Please sign in again.</div>
            <?php endif; ?>
            <?php if (isset($_GET['reset'])): ?>
                <div class="alert alert-success py-2 small">Password updated. Please sign in.</div>
            <?php endif; ?>

            <form method="post" autocomplete="off">
                <?= csrfField() ?>
                <div class="mb-3">
                    <label class="form-label">Username or email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" name="username" placeholder="admin" required autofocus>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control" name="password" id="pw" placeholder="••••••••" required>
                        <button class="btn btn-outline-secondary" type="button"
                                onclick="var i=document.getElementById('pw');i.type=i.type==='password'?'text':'password';this.querySelector('i').classList.toggle('bi-eye-slash');">
                            <i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <div class="d-flex justify-content-end mb-3">
                    <a href="<?= e(baseUrl('forgot_password.php')) ?>" class="small">Forgot password?</a>
                </div>
                <button class="btn btn-primary w-100 py-2" type="submit">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
                </button>
            </form>

          
        </div>
    </div>
</div>
</body>
</html>
