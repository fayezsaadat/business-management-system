<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle  = t('notifications');
$activeMenu = '';
$pdo  = db();
$uid  = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (($_POST['action'] ?? '') === 'read_all') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? OR user_id IS NULL')->execute([$uid]);
        flash('success', 'All notifications marked as read.');
    } elseif (($_POST['action'] ?? '') === 'read' && ctype_digit((string)($_POST['id'] ?? ''))) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND (user_id = ? OR user_id IS NULL)')
            ->execute([(int)$_POST['id'], $uid]);
    }
    redirect('notifications.php' . (isset($_GET['page']) ? '?page=' . (int)$_GET['page'] : ''));
}

$page = max(1, (int)($_GET['page'] ?? 1));
$per  = 25;

$count = (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE user_id = $uid OR user_id IS NULL")->fetchColumn();

$stmt = $pdo->prepare(
    'SELECT * FROM notifications WHERE user_id = ? OR user_id IS NULL ORDER BY id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per)
);
$stmt->execute([$uid]);
$rows = $stmt->fetchAll();

$iconMap = ['info' => 'bi-info-circle', 'success' => 'bi-check-circle', 'warning' => 'bi-exclamation-triangle', 'danger' => 'bi-x-octagon'];

include __DIR__ . '/includes/header.php';
?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><?= number_format($count) ?> notifications</span>
        <form method="post" action="">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="read_all">
            <button class="btn btn-sm btn-outline-primary"><i class="bi bi-check2-all me-1"></i>Mark all as read</button>
        </form>
    </div>
    <div class="list-group list-group-flush">
        <?php foreach ($rows as $n): ?>
            <a class="list-group-item list-group-item-action d-flex gap-3 align-items-start <?= !(int)$n['is_read'] ? 'bg-primary-subtle bg-opacity-25' : '' ?>"
               href="<?= e($n['link'] ? baseUrl($n['link']) : '#') ?>">
                <span class="icon notif-<?= e($n['type']) ?> rounded d-inline-grid mt-1" style="width:34px;height:34px;place-items:center">
                    <i class="bi <?= e($iconMap[$n['type']] ?? 'bi-bell') ?>"></i>
                </span>
                <span class="flex-grow-1">
                    <span class="d-block fw-semibold"><?= e($n['title']) ?></span>
                    <span class="d-block text-muted small"><?= e($n['message'] ?? '') ?></span>
                </span>
                <span class="text-muted small flex-shrink-0"><?= e($n['created_at']) ?></span>
            </a>
        <?php endforeach; ?>
        <?php if (!$rows): ?><div class="text-center text-muted py-4">No notifications yet.</div><?php endif; ?>
    </div>
    <div class="card-body border-top">
        <?= paginate($count, $page, $per, '') ?>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
