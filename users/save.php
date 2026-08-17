<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();

$id        = postInt('id');
$name      = (string)post('name');
$username  = strtolower((string)post('username'));
$email     = (string)post('email');
$roleId    = postInt('role_id');
$employee  = postInt('employee_id') ?: null;
$status    = post('status') === 'inactive' ? 'inactive' : 'active';
$password  = (string)($_POST['password'] ?? '');

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('danger', 'Name and a valid email are required.');
    redirect('users/index.php');
}

$pdo = db();

/* role checks */
$roleQ = $pdo->prepare('SELECT name FROM roles WHERE id = ?');
$roleQ->execute([$roleId]);
$roleName = $roleQ->fetchColumn();
if (!$roleName) { flash('danger', 'Unknown role.'); redirect('users/index.php'); }
if ($roleName === 'Super Admin' && !can('roles.manage')) {
    flash('danger', 'Only a Super Admin can grant the Super Admin role.');
    redirect('users/index.php');
}

try {
    if ($id > 0) {
        requirePermission('users.edit');

        /* email unique */
        $chk = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
        $chk->execute([$email, $id]);
        if ($chk->fetchColumn()) throw new RuntimeException('Email already in use.');

        /* protect last Super Admin */
        $cur = $pdo->prepare('SELECT r.name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?');
        $cur->execute([$id]);
        $curRole = $cur->fetchColumn();
        if ($curRole === 'Super Admin' && $roleName !== 'Super Admin') {
            $count = (int)$pdo->query("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'Super Admin' AND u.status='active'")->fetchColumn();
            if ($count <= 1) throw new RuntimeException('Cannot demote the last active Super Admin.');
        }

        $pdo->prepare('UPDATE users SET name=?, email=?, role_id=?, employee_id=?, status=? WHERE id=?')
            ->execute([$name, $email, $roleId, $employee, $status, $id]);

        if ($password !== '') {
            if (strlen($password) < 8) throw new RuntimeException('Password must be at least 8 characters.');
            $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            logActivity('users.password_reset', "Admin set a new password for user #$id");
        }
        logActivity('users.update', "Updated user #$id ($email)");
        flash('success', 'User updated.');
    } else {
        requirePermission('users.create');
        if ($username === '' || !preg_match('/^[a-z0-9_.-]{3,50}$/', $username)) {
            throw new RuntimeException('Username: 3–50 chars, letters, numbers, dot, dash, underscore.');
        }
        if (strlen($password) < 8) throw new RuntimeException('Password must be at least 8 characters.');
        $chk = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? OR email = ?');
        $chk->execute([$username, $email]);
        if ($chk->fetchColumn()) throw new RuntimeException('Username or email already in use.');

        $pdo->prepare('INSERT INTO users (role_id, employee_id, name, username, email, password, status) VALUES (?,?,?,?,?,?,?)')
            ->execute([$roleId, $employee, $name, $username, $email, password_hash($password, PASSWORD_DEFAULT), $status]);
        logActivity('users.create', "Created user $username with role $roleName");
        flash('success', "User $username created.");
    }
} catch (RuntimeException $ex) {
    flash('danger', $ex->getMessage());
}
redirect('users/index.php');
