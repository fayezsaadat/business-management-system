<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('inventory.view');

$pageTitle  = 'Inventory History';
$activeMenu = 'inventory';
$pdo = db();

$prodId = (int)($_GET['product'] ?? 0);
$type   = $_GET['type'] ?? '';
$from   = $_GET['from'] ?? '';
$to     = $_GET['to'] ?? '';
$page   = max(1, (int)($_GET['page'] ?? 1));
$per    = max(5, (int)setting('items_per_page', '15'));

$where = '1=1';
$args  = [];
if ($prodId) { $where .= ' AND it.product_id = ?'; $args[] = $prodId; }
if (in_array($type, ['in', 'out', 'adjustment'], true)) { $where .= ' AND it.type = ?'; $args[] = $type; }
if (validDate($from)) { $where .= ' AND it.created_at >= ?'; $args[] = $from . ' 00:00:00'; }
if (validDate($to))   { $where .= ' AND it.created_at <= ?'; $args[] = $to . ' 23:59:59'; }

$total = $pdo->prepare("SELECT COUNT(*) FROM inventory_transactions it WHERE $where");
$total->execute($args);
$totalRows = (int)$total->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT it.*, p.name AS product, p.sku, p.unit, u.name AS user_name
     FROM inventory_transactions it
     JOIN products p ON p.id = it.product_id
     LEFT JOIN users u ON u.id = it.user_id
     WHERE $where ORDER BY it.id DESC LIMIT $per OFFSET " . (($page - 1) * $per)
);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$products = $pdo->query('SELECT id, name FROM products ORDER BY name')->fetchAll();
$qs = '&product=' . $prodId . '&type=' . urlencode($type) . '&from=' . urlencode($from) . '&to=' . urlencode($to);

include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header">
        <form class="row g-2 align-items-end" method="get">
            <div class="col-auto">
                <label class="form-label small mb-1">Product</label>
                <select class="form-select form-select-sm" name="product">
                    <option value="0">All products</option>
                    <?php foreach ($products as $pp): ?>
                        <option value="<?= (int)$pp['id'] ?>" <?= $prodId === (int)$pp['id'] ? 'selected' : '' ?>><?= e($pp['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label small mb-1">Type</label>
                <select class="form-select form-select-sm" name="type">
                    <option value="">All</option>
                    <?php foreach (['in' => 'Stock in', 'out' => 'Stock out', 'adjustment' => 'Adjustment'] as $k => $lbl): ?>
                        <option value="<?= e($k) ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto"><label class="form-label small mb-1">From</label><input class="form-control form-control-sm" type="date" name="from" value="<?= e($from) ?>"></div>
            <div class="col-auto"><label class="form-label small mb-1">To</label><input class="form-control form-control-sm" type="date" name="to" value="<?= e($to) ?>"></div>
            <div class="col-auto">
                <button class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a class="btn btn-sm btn-outline-secondary" href="index.php"><i class="bi bi-arrow-left"></i></a>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Date</th><th>Product</th><th>Type</th><th>Reference</th><th class="text-end">Qty</th><th class="text-end">Balance</th><th class="text-end">Unit cost</th><th>By</th><th>Note</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="text-muted small"><?= e($r['created_at']) ?></td>
                    <td><a class="text-decoration-none" href="<?= e(baseUrl('products/view.php?id=' . $r['product_id'])) ?>"><?= e($r['product']) ?></a>
                        <div class="text-muted small"><?= e($r['sku']) ?></div></td>
                    <td><span class="badge text-bg-<?= $r['type'] === 'in' ? 'success' : ($r['type'] === 'out' ? 'danger' : 'info') ?>"><?= e($r['type']) ?></span></td>
                    <td class="text-muted small"><?= e($r['reference_type'] ?? 'manual') ?><?= $r['reference_id'] ? ' #' . (int)$r['reference_id'] : '' ?></td>
                    <td class="text-end"><?= e(fqty($r['quantity'])) ?> <?= e($r['unit']) ?></td>
                    <td class="text-end"><?= e(fqty($r['balance_after'] ?? 0)) ?></td>
                    <td class="text-end"><?= $r['unit_cost'] !== null ? e(money($r['unit_cost'])) : '—' ?></td>
                    <td class="text-muted small"><?= e($r['user_name'] ?? '—') ?></td>
                    <td class="text-muted small"><?= e($r['note'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="9" class="text-center text-muted py-4">No movements found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="text-muted small"><?= number_format($totalRows) ?> movements</span>
        <?= paginate($totalRows, $page, $per, $qs) ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
