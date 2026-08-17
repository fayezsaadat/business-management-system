<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle  = t('search');
$activeMenu = '';
$q   = trim((string)($_GET['q'] ?? ''));
$pdo = db();
$like = "%$q%";

$customers = $suppliers = $products = $invoices = [];
if ($q !== '' && strlen($q) >= 2) {
    if (can('customers.view')) {
        $s = $pdo->prepare("SELECT id, code, name, phone FROM customers WHERE name LIKE ? OR code LIKE ? OR phone LIKE ? LIMIT 8");
        $s->execute([$like, $like, $like]);
        $customers = $s->fetchAll();
    }
    if (can('suppliers.view')) {
        $s = $pdo->prepare("SELECT id, code, name, phone FROM suppliers WHERE name LIKE ? OR code LIKE ? OR phone LIKE ? LIMIT 8");
        $s->execute([$like, $like, $like]);
        $suppliers = $s->fetchAll();
    }
    if (can('products.view')) {
        $s = $pdo->prepare("SELECT id, sku, name, quantity FROM products WHERE name LIKE ? OR sku LIKE ? OR barcode LIKE ? LIMIT 8");
        $s->execute([$like, $like, $like]);
        $products = $s->fetchAll();
    }
    if (can('invoices.view')) {
        $s = $pdo->prepare("SELECT i.id, i.invoice_no, i.total, i.status, COALESCE(c.name,'Walk-in') cust
                            FROM invoices i LEFT JOIN customers c ON c.id = i.customer_id
                            WHERE i.invoice_no LIKE ? LIMIT 8");
        $s->execute([$like]);
        $invoices = $s->fetchAll();
    }
}

include __DIR__ . '/includes/header.php';
?>
<div class="card mb-4">
    <div class="card-body">
        <form class="d-flex gap-2" method="get">
            <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search customers, suppliers, products, invoices…" autofocus>
            <button class="btn btn-primary"><i class="bi bi-search"></i></button>
        </form>
    </div>
</div>

<?php if ($q !== ''): ?>
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Customers</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($customers as $r): ?>
                    <a class="list-group-item list-group-item-action d-flex justify-content-between" href="<?= e(baseUrl('customers/view.php?id=' . $r['id'])) ?>">
                        <span><?= e($r['name']) ?> <span class="text-muted small"><?= e($r['code']) ?></span></span>
                        <span class="text-muted small"><?= e($r['phone'] ?? '') ?></span>
                    </a>
                <?php endforeach; ?>
                <?php if (!$customers): ?><li class="list-group-item text-muted small">No matches.</li><?php endif; ?>
            </ul>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Invoices</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($invoices as $r): ?>
                    <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="<?= e(baseUrl('invoices/view.php?id=' . $r['id'])) ?>">
                        <span><?= e($r['invoice_no']) ?> <span class="text-muted small"><?= e($r['cust']) ?></span></span>
                        <span><?= e(money($r['total'])) ?> <?= statusBadge($r['status']) ?></span>
                    </a>
                <?php endforeach; ?>
                <?php if (!$invoices): ?><li class="list-group-item text-muted small">No matches.</li><?php endif; ?>
            </ul>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Products</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($products as $r): ?>
                    <a class="list-group-item list-group-item-action d-flex justify-content-between" href="<?= e(baseUrl('products/view.php?id=' . $r['id'])) ?>">
                        <span><?= e($r['name']) ?> <span class="text-muted small"><?= e($r['sku']) ?></span></span>
                        <span class="badge text-bg-<?= (float)$r['quantity'] <= 0 ? 'danger' : 'success' ?>"><?= e(fqty($r['quantity'])) ?> in stock</span>
                    </a>
                <?php endforeach; ?>
                <?php if (!$products): ?><li class="list-group-item text-muted small">No matches.</li><?php endif; ?>
            </ul>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Suppliers</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($suppliers as $r): ?>
                    <a class="list-group-item list-group-item-action d-flex justify-content-between" href="<?= e(baseUrl('suppliers/view.php?id=' . $r['id'])) ?>">
                        <span><?= e($r['name']) ?> <span class="text-muted small"><?= e($r['code']) ?></span></span>
                        <span class="text-muted small"><?= e($r['phone'] ?? '') ?></span>
                    </a>
                <?php endforeach; ?>
                <?php if (!$suppliers): ?><li class="list-group-item text-muted small">No matches.</li><?php endif; ?>
            </ul>
        </div>
    </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
