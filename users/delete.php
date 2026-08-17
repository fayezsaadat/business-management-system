<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();
requirePermission('users.delete');

$id = postInt('id');
if ($id === (int)$_SESSION['user_id']) {
    flash('danger', 'You cannot delete your own account.');
    redirect('users/index.php');
}

$pdo = db();
try {
    $stmt = $pdo->prepare('SELECT u.username, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?');
    $stmt->execute([$id]);
    $u = $stmt->fetch();
    if (!$u) { flash('danger', 'User not found.'); redirect('users/index.php'); }

    if ($u['role_name'] === 'Super Admin') {
        $count = (int)$pdo->query("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name='Super Admin' AND u.status='active'")->fetchColumn();
        if ($count <= 1) throw new RuntimeException('Cannot delete the last Super Admin.');
    }

    /* sales/purchases reference user_id without cascade — block when in use */
    $used = (int)$pdo->query("SELECT (SELECT COUNT(*) FROM sales WHERE user_id=$id) + (SELECT COUNT(*) FROM purchases WHERE user_id=$id)")->fetchColumn();
    if ($used > 0) throw new RuntimeException('This user has recorded sales/purchases — set the account inactive instead.');

    $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    logActivity('users.delete', "Deleted user {$u['username']}");
    flash('success', 'User deleted.');
} catch (RuntimeException $ex) {
    flash('danger', $ex->getMessage());
} catch (PDOException $ex) {
    flash('danger', 'Cannot delete this user (records attached). Set inactive instead.');
}
redirect('users/index.php');
