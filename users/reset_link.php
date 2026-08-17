<?php
/** Admin-triggered password reset link for a user (handy when SMTP is unavailable). */
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();
requirePermission('users.edit');

$id = postInt('id');
$stmt = db()->prepare('SELECT username, status FROM users WHERE id = ?');
$stmt->execute([$id]);
$u = $stmt->fetch();

if ($u) {
    $token = bin2hex(random_bytes(32));
    db()->prepare('UPDATE users SET reset_token = ?, reset_expires = DATE_ADD(NOW(), INTERVAL 24 HOUR) WHERE id = ?')
        ->execute([hash('sha256', $token), $id]);
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $link   = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
            . rtrim(dirname(dirname($_SERVER['PHP_SELF'] ?? '')), '/\\')
            . '/reset_password.php?token=' . $token;
    logActivity('users.reset_link', "Generated reset link for {$u['username']}");
    flash('info', "Reset link for {$u['username']} (valid 24h): " . $link);
}
redirect('users/index.php');
