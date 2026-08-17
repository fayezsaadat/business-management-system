<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('products.view');

$id = (int)($_GET['id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category, s.name AS supplier FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     LEFT JOIN suppliers s ON s.id = p.supplier_id WHERE p.id = ?'
);
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) { flash('danger', 'Product not found.'); redirect('products/index.php'); }

$pageTitle  = $p['name'];
$activeMenu = 'products';

$hist = $pdo->prepare(
    'SELECT it.*, u.name AS user_name FROM inventory_transactions it
     LEFT JOIN users u ON u.id = it.user_id
     WHERE it.product_id = ? ORDER BY it.id DESC LIMIT 50'
);
$hist->execute([$id]);
$history = $hist->fetchAll();

$totalsSold = $pdo->prepare(
    "SELECT COALESCE(SUM(si.quantity),0) FROM sale_items si
     JOIN sales s ON s.id = si.sale_id JOIN invoices i ON i.sale_id = s.id
     WHERE si.product_id = ? AND i.status <> 'cancelled'"
);
$totalsSold->execute([$id]);
$qtySold = (float)$totalsSold->fetchColumn();

$stockVal = (float)$p['quantity'] * (float)$p['purchase_price'];

include __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <div class="text-center mb-3">
                    <?php if ($p['image']): ?>
                        <img src="<?= e(baseUrl(UPLOAD_URL . $p['image'])) ?>" class="rounded" style="width:130px;height:130px;object-fit:cover" alt="">
                    <?php else: ?>
                        <span class="rounded bg-body-secondary d-inline-grid" style="width:130px;height:130px;place-items:center"><i class="bi bi-box-seam fs-1 text-muted"></i></span>
                    <?php endif; ?>
                </div>
                <h5 class="text-center mb-1"><?= e($p['name']) ?></h5>
                <div class="text-center text-muted small mb-3"><?= e($p['sku']) ?><?= $p['barcode'] ? ' · ' . e($p['barcode']) : '' ?></div>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item px-0 d-flex justify-content-between"><span>Category</span><strong><?= e($p['category'] ?? '—') ?></strong></li>
                    <li class="list-group-item px-0 d-flex justify-content-between"><span>Supplier</span><strong><?= e($p['supplier'] ?? '—') ?></strong></li>
                    <li class="list-group-item px-0 d-flex justify-content-between"><span>Purchase price</span><strong><?= e(money($p['purchase_price'])) ?></strong></li>
                    <li class="list-group-item px-0 d-flex justify-content-between"><span>Selling price</span><strong><?= e(money($p['selling_price'])) ?></strong></li>
                    <li class="list-group-item px-0 d-flex justify-content-between"><span>Tax rate</span><strong><?= e(fqty($p['tax_rate'])) ?>%</strong></li>
                    <li class="list-group-item px-0 d-flex justify-content-between"><span>In stock</span>
                        <strong><span class="badge text-bg-<?= (float)$p['quantity'] <= 0 ? 'danger' : ((float)$p['quantity'] <= (float)$p['min_stock'] ? 'warning' : 'success') ?>">
                            <?= e(fqty($p['quantity'])) ?> <?= e($p['unit']) ?></span></strong></li>
                    <li class="list-group-item px-0 d-flex justify-content-between"><span>Min. stock alert</span><strong><?= e(fqty($p['min_stock'])) ?></strong></li>
                    <li class="list-group-item px-0 d-flex justify-content-between"><span>Stock value</span><strong><?= e(money($stockVal)) ?></strong></li>
                    <li class="list-group-item px-0 d-flex justify-content-between"><span>Total sold</span><strong><?= e(fqty($qtySold)) ?> <?= e($p['unit']) ?></strong></li>
                </ul>
                <?php if ($p['description']): ?><p class="text-muted small mt-3 mb-0"><?= e($p['description']) ?></p><?php endif; ?>
                <div class="d-flex gap-2 mt-3">
                    <a class="btn btn-sm btn-outline-secondary" href="index.php"><i class="bi bi-arrow-left"></i> Back</a>
                    <?php if (can('inventory.adjust')): ?>
                    <a class="btn btn-sm btn-outline-primary" href="<?= e(baseUrl('inventory/index.php?adjust=' . $p['id'])) ?>"><i class="bi bi-sliders"></i> Adjust stock</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Inventory history</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Date</th><th>Type</th><th>Reference</th><th class="text-end">Qty</th><th class="text-end">Balance</th><th>By</th><th>Note</th></tr></thead>
                    <tbody>
                    <?php foreach ($history as $h): ?>
                        <?php
                        $refLabel = $h['reference_type'] ?? 'manual';
                        if ($h['reference_type'] === 'sale') {
                            $no = db()->prepare('SELECT s.sale_no, i.id AS iid FROM sales s JOIN invoices i ON i.sale_id = s.id WHERE s.id = ?');
                            $no->execute([$h['reference_id']]);
                            $ref = $no->fetch();
                            $refLabel = $ref ? $ref['sale_no'] : 'sale';
                            $refLink  = $ref ? baseUrl('invoices/view.php?id=' . $ref['iid']) : null;
                        } elseif ($h['reference_type'] === 'purchase') {
                            $no = db()->prepare('SELECT purchase_no FROM purchases WHERE id = ?');
                            $no->execute([$h['reference_id']]);
                            $refLabel = $no->fetchColumn() ?: 'purchase';
                            $refLink  = baseUrl('purchases/view.php?id=' . $h['reference_id']);
                        } else { $refLink = null; }
                        ?>
                        <tr>
                            <td><?= e(fdate($h['created_at'])) ?></td>
                            <td><span class="badge text-bg-<?= $h['type'] === 'in' ? 'success' : ($h['type'] === 'out' ? 'danger' : 'info') ?>"><?= e($h['type']) ?></span></td>
                            <td><?php if ($refLink ?? null): ?><a href="<?= e($refLink) ?>"><?= e($refLabel) ?></a><?php else: ?><?= e($refLabel) ?><?php endif; ?></td>
                            <td class="text-end"><?= e(fqty($h['quantity'])) ?></td>
                            <td class="text-end"><?= e(fqty($h['balance_after'] ?? 0)) ?></td>
                            <td class="text-muted small"><?= e($h['user_name'] ?? '—') ?></td>
                            <td class="text-muted small"><?= e($h['note'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$history): ?><tr><td colspan="7" class="text-center text-muted py-4">No stock movements yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
