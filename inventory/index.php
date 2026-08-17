<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('inventory.view');

$pageTitle  = t('inventory');
$activeMenu = 'inventory';
$pdo = db();

$q    = trim((string)($_GET['q'] ?? ''));
$fl   = $_GET['filter'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$per  = max(5, (int)setting('items_per_page', '15'));
$adjustId = (int)($_GET['adjust'] ?? 0);

$where = "p.status = 'active'";
$args  = [];
if ($q !== '') { $where .= ' AND (p.name LIKE ? OR p.sku LIKE ?)'; $like = "%$q%"; $args = [$like, $like]; }
if ($fl === 'low') $where .= ' AND p.quantity <= p.min_stock';
if ($fl === 'out') $where .= ' AND p.quantity <= 0';

$total = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $where");
$total->execute($args);
$totalRows = (int)$total->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT p.id, p.name, p.sku, p.unit, p.quantity, p.min_stock, p.purchase_price, p.selling_price,
            c.name AS category, (p.quantity * p.purchase_price) AS stock_value
     FROM products p LEFT JOIN categories c ON c.id = p.category_id
     WHERE $where ORDER BY p.quantity ASC, p.name LIMIT $per OFFSET " . (($page - 1) * $per)
);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$summary = $pdo->query(
    "SELECT COUNT(*) items,
            COALESCE(SUM(quantity),0) units,
            COALESCE(SUM(quantity*purchase_price),0) cost_value,
            COALESCE(SUM(quantity*selling_price),0) retail_value,
            SUM(quantity <= min_stock) low_count
     FROM products WHERE status='active'"
)->fetch();

$products = $pdo->query("SELECT id, name, sku, quantity, unit FROM products WHERE status='active' ORDER BY name")->fetchAll();
$adjustProduct = null;
if ($adjustId) {
    foreach ($products as $pp) if ((int)$pp['id'] === $adjustId) $adjustProduct = $pp;
}

$qs = '&q=' . urlencode($q) . '&filter=' . urlencode($fl);
include __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="card"><div class="card-body stat-card"><span class="stat-icon bg-grad-8"><i class="bi bi-boxes"></i></span>
        <div><div class="stat-value"><?= number_format((int)$summary['items']) ?></div><div class="stat-label">Products</div></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card"><div class="card-body stat-card"><span class="stat-icon bg-grad-4"><i class="bi bi-stack"></i></span>
        <div><div class="stat-value"><?= e(fqty($summary['units'])) ?></div><div class="stat-label">Total units</div></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card"><div class="card-body stat-card"><span class="stat-icon bg-grad-2"><i class="bi bi-cash-stack"></i></span>
        <div><div class="stat-value"><?= e(money($summary['cost_value'])) ?></div><div class="stat-label">Stock value (cost)</div></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card"><div class="card-body stat-card"><span class="stat-icon bg-grad-3"><i class="bi bi-exclamation-triangle"></i></span>
        <div><div class="stat-value"><?= number_format((int)$summary['low_count']) ?></div><div class="stat-label">Low-stock items</div></div></div></div></div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form class="d-flex flex-wrap gap-2" method="get">
            <input class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Search product / SKU…" style="width:220px">
            <select class="form-select form-select-sm" name="filter" style="width:auto" onchange="this.form.submit()">
                <option value="">All stock levels</option>
                <option value="low" <?= $fl === 'low' ? 'selected' : '' ?>>Low stock</option>
                <option value="out" <?= $fl === 'out' ? 'selected' : '' ?>>Out of stock</option>
            </select>
            <button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
        </form>
        <div class="d-flex gap-2">
            <a class="btn btn-sm btn-outline-secondary" href="transactions.php"><i class="bi bi-clock-history me-1"></i>Movement history</a>
            <?php if (can('inventory.adjust')): ?>
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#adjustModal"><i class="bi bi-sliders me-1"></i>Stock adjustment</button>
            <?php endif; ?>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Product</th><th>Category</th><th class="text-end">Quantity</th><th class="text-end">Min</th><th>Level</th><th class="text-end">Cost value</th><th class="text-end">Retail value</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <?php
                $pct = (float)$r['min_stock'] > 0 ? min(100, ((float)$r['quantity'] / ((float)$r['min_stock'] * 2)) * 100) : 100;
                $cls = (float)$r['quantity'] <= 0 ? 'danger' : ((float)$r['quantity'] <= (float)$r['min_stock'] ? 'warning' : 'success');
                ?>
                <tr>
                    <td><a class="fw-semibold text-decoration-none" href="<?= e(baseUrl('products/view.php?id=' . $r['id'])) ?>"><?= e($r['name']) ?></a>
                        <div class="text-muted small"><?= e($r['sku']) ?></div></td>
                    <td><?= e($r['category'] ?? '-') ?></td>
                    <td class="text-end"><span class="badge text-bg-<?= $cls ?>"><?= e(fqty($r['quantity'])) ?> <?= e($r['unit']) ?></span></td>
                    <td class="text-end text-muted"><?= e(fqty($r['min_stock'])) ?></td>
                    <td style="min-width:120px"><div class="progress" style="height:6px"><div class="progress-bar bg-<?= $cls ?>" style="width:<?= (int)$pct ?>%"></div></div></td>
                    <td class="text-end"><?= e(money($r['stock_value'])) ?></td>
                    <td class="text-end"><?= e(money($r['retail_value'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">Nothing found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="text-muted small"><?= number_format($totalRows) ?> items</span>
        <?= paginate($totalRows, $page, $per, $qs) ?>
    </div>
</div>

<?php if (can('inventory.adjust')): ?>
<div class="modal fade" id="adjustModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="adjust.php">
            <?= csrfField() ?>
            <div class="modal-header"><h5 class="modal-title">Stock adjustment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label required">Product</label>
                    <select class="form-select" name="product_id" id="adj_product" required>
                        <?php foreach ($products as $pp): ?>
                            <option value="<?= (int)$pp['id'] ?>" <?= $adjustId === (int)$pp['id'] ? 'selected' : '' ?>>
                                <?= e($pp['name'] . ' (' . $pp['sku'] . ') — current: ' . fqty($pp['quantity']) . ' ' . $pp['unit']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label required">Adjustment type</label>
                    <select class="form-select" name="mode" required>
                        <option value="in">Stock in (add)</option>
                        <option value="out">Stock out (remove)</option>
                        <option value="set">Set absolute quantity (physical count)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label required">Quantity</label>
                    <input class="form-control" type="number" step="0.01" min="0" name="quantity" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Reason / note</label>
                    <input class="form-control" name="note" placeholder="e.g. damaged goods, stock count, bonus units…">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('cancel')) ?></button>
                <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Apply adjustment</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<?php if ($adjustProduct && can('inventory.adjust')): ?>
<script>document.addEventListener('DOMContentLoaded', function(){ new bootstrap.Modal(document.getElementById('adjustModal')).show(); });</script>
<?php endif; ?>
