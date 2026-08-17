<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle  = 'My Profile';
$u = currentUser();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $name  = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please provide a valid name and email.';
        } else {
            $exists = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
            $exists->execute([$email, $u['id']]);
            if ($exists->fetchColumn()) {
                $error = 'That email is already in use.';
            } else {
                db()->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?')->execute([$name, $email, $u['id']]);
                logActivity('users.profile_update', 'Profile updated');
                flash('success', 'Profile updated.');
                redirect('profile.php');
            }
        }
    }

    if ($action === 'password') {
        $cur = (string)($_POST['current'] ?? '');
        $pw  = (string)($_POST['password'] ?? '');
        $pw2 = (string)($_POST['password2'] ?? '');
        $row = db()->prepare('SELECT password FROM users WHERE id = ?');
        $row->execute([$u['id']]);
        $stored = (string)$row->fetchColumn();

        $curOk = str_starts_with($stored, '$') ? password_verify($cur, $stored) : hash_equals($stored, $cur);
        if (!$curOk)            $error = 'Current password is incorrect.';
        elseif (strlen($pw) < 8) $error = 'New password must be at least 8 characters.';
        elseif ($pw !== $pw2)   $error = 'New passwords do not match.';
        else {
            db()->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
            logActivity('users.password_change', 'User changed their password');
            flash('success', 'Password changed successfully.');
            redirect('profile.php');
        }
    }
    $u = currentUser();
}

include __DIR__ . '/includes/header.php';
?>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card text-center">
            <div class="card-body py-4">
                <span class="avatar mx-auto mb-3" style="width:80px;height:80px;font-size:2rem"><?= e(strtoupper(substr($u['name'], 0, 1))) ?></span>
                <h5 class="mb-0"><?= e($u['name']) ?></h5>
                <div class="text-muted"><?= e($u['role_name']) ?></div>
                <hr>
                <div class="text-start small">
                    <div class="mb-2"><i class="bi bi-person me-2 text-muted"></i><?= e($u['username']) ?></div>
                    <div class="mb-2"><i class="bi bi-envelope me-2 text-muted"></i><?= e($u['email']) ?></div>
                    <div class="mb-2"><i class="bi bi-clock me-2 text-muted"></i>Last login: <?= e($u['last_login'] ?? '—') ?></div>
                    <div><i class="bi bi-calendar me-2 text-muted"></i>Member since: <?= e(fdate($u['created_at'])) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header">Profile details</div>
            <div class="card-body">
                <form method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="profile">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label required">Full name</label>
                            <input class="form-control" name="name" value="<?= e($u['name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">Email</label>
                            <input class="form-control" type="email" name="email" value="<?= e($u['email']) ?>" required>
                        </div>
                    </div>
                    <button class="btn btn-primary mt-3"><i class="bi bi-check2 me-1"></i><?= e(t('save')) ?></button>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Change password</div>
            <div class="card-body">
                <form method="post" autocomplete="off">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="password">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label required">Current password</label>
                            <input class="form-control" type="password" name="current" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required">New password</label>
                            <input class="form-control" type="password" name="password" required minlength="8">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required">Confirm new password</label>
                            <input class="form-control" type="password" name="password2" required minlength="8">
                        </div>
                    </div>
                    <button class="btn btn-primary mt-3"><i class="bi bi-key me-1"></i>Change password</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
