<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('purchases.view');

$pageTitle  = t('purchases');
$activeMenu = 'purchases';
$pdo = db();

$q      = trim((string)($_GET['q'] ?? ''));
$status = $_GET['status'] ?? '';
$from   = $_GET['from'] ?? '';
$to     = $_GET['to'] ?? '';
$page   = max(1, (int)($_GET['page'] ?? 1));
$per    = max(5, (int)setting('items_per_page', '15'));

$where = '1=1';
$args  = [];
if ($q !== '') {
    $where .= ' AND (p.purchase_no LIKE ? OR s.name LIKE ?)';
    $like = "%$q%";
    $args = [$like, $like];
}
if (in_array($status, ['pending', 'partial', 'paid', 'cancelled'], true)) { $where .= ' AND p.status = ?'; $args[] = $status; }
if (validDate($from)) { $where .= ' AND p.purchase_date >= ?'; $args[] = $from; }
if (validDate($to))   { $where .= ' AND p.purchase_date <= ?'; $args[] = $to; }

$count = $pdo->prepare("SELECT COUNT(*) FROM purchases p JOIN suppliers s ON s.id = p.supplier_id WHERE $where");
$count->execute($args);
$totalRows = (int)$count->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT p.*, s.name AS supplier, u.name AS buyer
     FROM purchases p JOIN suppliers s ON s.id = p.supplier_id JOIN users u ON u.id = p.user_id
     WHERE $where ORDER BY p.id DESC LIMIT $per OFFSET " . (($page - 1) * $per)
);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$qs = '&q=' . urlencode($q) . '&status=' . urlencode($status) . '&from=' . urlencode($from) . '&to=' . urlencode($to);

include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form class="d-flex flex-wrap gap-2" method="get">
            <input class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Purchase no / supplier…" style="width:200px">
            <select class="form-select form-select-sm" name="status" style="width:auto">
                <option value="">All statuses</option>
                <?php foreach (['paid', 'partial', 'pending', 'cancelled'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
                <?php endforeach; ?>
            </select>
            <input class="form-control form-control-sm" type="date" name="from" value="<?= e($from) ?>">
            <input class="form-control form-control-sm" type="date" name="to" value="<?= e($to) ?>">
            <button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button>
        </form>
        <?php if (can('purchases.create')): ?>
        <a class="btn btn-sm btn-primary" href="create.php"><i class="bi bi-plus-lg me-1"></i>New Purchase</a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Purchase</th><th>Supplier</th><th>Date</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Due</th><th>Status</th><th>By</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><a class="fw-semibold text-decoration-none" href="view.php?id=<?= (int)$r['id'] ?>"><?= e($r['purchase_no']) ?></a></td>
                    <td><?= e($r['supplier']) ?></td>
                    <td><?= e(fdate($r['purchase_date'])) ?></td>
                    <td class="text-end fw-semibold"><?= e(money($r['total'])) ?></td>
                    <td class="text-end text-success"><?= e(money($r['paid'])) ?></td>
                    <td class="text-end <?= (float)$r['due'] > 0 ? 'text-danger fw-semibold' : 'text-muted' ?>"><?= e(money($r['due'])) ?></td>
                    <td><?= statusBadge($r['status']) ?></td>
                    <td class="text-muted small"><?= e($r['buyer']) ?></td>
                    <td class="text-end table-actions">
                        <a class="btn btn-sm btn-outline-secondary" href="view.php?id=<?= (int)$r['id'] ?>"><i class="bi bi-eye"></i></a>
                        <?php if (can('purchases.cancel') && $r['status'] !== 'cancelled'): ?>
                        <form method="post" action="cancel.php" class="d-inline" data-confirm="Cancel purchase <?= e($r['purchase_no']) ?>? Stock will be removed if available.">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="9" class="text-center text-muted py-4">No purchases found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="text-muted small"><?= number_format($totalRows) ?> purchases</span>
        <?= paginate($totalRows, $page, $per, $qs) ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
