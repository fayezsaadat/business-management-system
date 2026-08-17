<?php
/**
 * Notifications JSON endpoint (polling) + mark-as-read actions.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

$pdo = db();
$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /* header-poll endpoints don't send the CSRF form token; restrict to same-site session and simple actions */
    $action = $_POST['action'] ?? '';
    if ($action === 'read' && ctype_digit((string)($_POST['id'] ?? ''))) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND (user_id = ? OR user_id IS NULL)')
            ->execute([(int)$_POST['id'], $uid]);
    } elseif ($action === 'read_all') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? OR user_id IS NULL')->execute([$uid]);
    }
    echo json_encode(['ok' => true]);
    exit;
}

$count = (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE is_read = 0 AND (user_id = $uid OR user_id IS NULL)")->fetchColumn();

$stmt = $pdo->prepare(
    'SELECT id, type, title, message, link, is_read, created_at
     FROM notifications WHERE user_id = ? OR user_id IS NULL ORDER BY id DESC LIMIT 8'
);
$stmt->execute([$uid]);

echo json_encode(['count' => $count, 'items' => $stmt->fetchAll()]);
