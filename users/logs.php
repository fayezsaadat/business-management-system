<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('users.view');

$pageTitle  = t('activity_logs');
$activeMenu = 'users';
$pdo = db();

$userId = (int)($_GET['user'] ?? 0);
$action = trim((string)($_GET['action'] ?? ''));
$from   = $_GET['from'] ?? '';
$to     = $_GET['to'] ?? '';
$page   = max(1, (int)($_GET['page'] ?? 1));
$per    = 30;

$where = '1=1';
$args  = [];
if ($userId) { $where .= ' AND l.user_id = ?'; $args[] = $userId; }
if ($action !== '') { $where .= ' AND l.action LIKE ?'; $args[] = $action . '%'; }
if (validDate($from)) { $where .= ' AND l.created_at >= ?'; $args[] = $from . ' 00:00:00'; }
if (validDate($to))   { $where .= ' AND l.created_at <= ?'; $args[] = $to . ' 23:59:59'; }

$count = $pdo->prepare("SELECT COUNT(*) FROM activity_logs l WHERE $where");
$count->execute($args);
$totalRows = (int)$count->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT l.*, u.name AS user_name, u.username
     FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id
     WHERE $where ORDER BY l.id DESC LIMIT $per OFFSET " . (($page - 1) * $per)
);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$users   = $pdo->query('SELECT id, name FROM users ORDER BY name')->fetchAll();
$actions = $pdo->query('SELECT DISTINCT action FROM activity_logs ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
$qs = '&user=' . $userId . '&action=' . urlencode($action) . '&from=' . urlencode($from) . '&to=' . urlencode($to);

include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form class="d-flex flex-wrap gap-2" method="get">
            <select class="form-select form-select-sm" name="user">
                <option value="0">All users</option>
                <?php foreach ($users as $u): ?>
                    <option value="<?= (int)$u['id'] ?>" <?= $userId === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select class="form-select form-select-sm" name="action">
                <option value="">All actions</option>
                <?php foreach ($actions as $a): ?>
                    <option value="<?= e($a) ?>" <?= $action === $a ? 'selected' : '' ?>><?= e($a) ?></option>
                <?php endforeach; ?>
            </select>
            <input class="form-control form-control-sm" type="date" name="from" value="<?= e($from) ?>">
            <input class="form-control form-control-sm" type="date" name="to" value="<?= e($to) ?>">
            <button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button>
        </form>
        <a class="btn btn-sm btn-outline-secondary" href="index.php"><i class="bi bi-arrow-left me-1"></i>Users</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Date & time</th><th>User</th><th>Action</th><th>Details</th><th>IP address</th><th>Browser</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="text-muted small"><?= e($r['created_at']) ?></td>
                    <td><span class="fw-semibold"><?= e($r['user_name'] ?? 'system') ?></span><div class="text-muted small"><?= e($r['username'] ?? '') ?></div></td>
                    <td><code class="small"><?= e($r['action']) ?></code></td>
                    <td class="small"><?= e($r['details'] ?? '') ?></td>
                    <td class="text-muted small"><?= e($r['ip_address'] ?? '') ?></td>
                    <td class="text-muted small text-truncate" style="max-width:180px" title="<?= e($r['user_agent'] ?? '') ?>"><?= e($r['user_agent'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">No log entries.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="text-muted small"><?= number_format($totalRows) ?> entries</span>
        <?= paginate($totalRows, $page, $per, $qs) ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
