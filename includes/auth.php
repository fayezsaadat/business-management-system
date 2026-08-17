<?php
/**
 * Authentication guard — include at the top of every protected page.
 */
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

if (empty($_SESSION['user_id'])) {
    redirect('login.php');
}

$user = currentUser();
if (!$user || $user['status'] !== 'active') {
    session_destroy();
    redirect('login.php');
}

/* Idle timeout: 8 hours */
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 8 * 3600)) {
    session_destroy();
    redirect('login.php?timeout=1');
}
$_SESSION['last_activity'] = time();
