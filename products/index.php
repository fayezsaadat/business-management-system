<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('products.view');

$pageTitle  = t('products');
$activeMenu = 'products';
$pdo = db();

$q    = trim((string)($_GET['q'] ?? ''));
$cat  = (int)($_GET['category'] ?? 0);
$fl   = $_GET['filter'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$per  = max(5, (int)setting('items_per_page', '15'));

$where = '1=1';
$args  = [];
if ($q !== '') {
    $where .= ' AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)';
    $like = "%$q%";
    $args = [$like, $like, $like];
}
if ($cat > 0) { $where .= ' AND p.category_id = ?'; $args[] = $cat; }
if ($fl === 'low')  $where .= ' AND p.quantity <= p.min_stock';
if ($fl === 'out')  $where .= ' AND p.quantity <= 0';

$total = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $where");
$total->execute($args);
$totalRows = (int)$total->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT p.*, c.name AS category, s.name AS supplier
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     LEFT JOIN suppliers s ON s.id = p.supplier_id
     WHERE $where ORDER BY p.id DESC LIMIT $per OFFSET " . (($page - 1) * $per)
);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$suppliers  = $pdo->query("SELECT id, name FROM suppliers WHERE status='active' ORDER BY name")->fetchAll();
$qs = '&q=' . urlencode($q) . '&category=' . $cat . '&filter=' . urlencode($fl);

include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form class="d-flex flex-wrap gap-2" method="get">
            <input class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Search name, SKU, barcode…" style="width:220px">
            <select class="form-select form-select-sm" name="category" style="width:auto" onchange="this.form.submit()">
                <option value="0">All categories</option>
                <?php foreach ($categories as $cc): ?>
                    <option value="<?= (int)$cc['id'] ?>" <?= $cat === (int)$cc['id'] ? 'selected' : '' ?>><?= e($cc['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select class="form-select form-select-sm" name="filter" style="width:auto" onchange="this.form.submit()">
                <option value="">All stock</option>
                <option value="low" <?= $fl === 'low' ? 'selected' : '' ?>>Low stock</option>
                <option value="out" <?= $fl === 'out' ? 'selected' : '' ?>>Out of stock</option>
            </select>
            <button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
        </form>
        <div class="d-flex gap-2">
            <?php if (can('categories.manage')): ?>
            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#categoryModal"><i class="bi bi-tags me-1"></i>Categories</button>
            <?php endif; ?>
            <?php if (can('products.create')): ?>
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#productModal" onclick="openProductModal()"><i class="bi bi-plus-lg me-1"></i><?= e(t('add')) ?></button>
            <?php endif; ?>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th style="width:52px"></th><th>Product</th><th>Category</th><th>Supplier</th>
                    <th class="text-end">Purchase</th><th class="text-end">Selling</th><th class="text-end">Tax</th>
                    <th class="text-end">Stock</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td>
                        <?php if ($r['image']): ?>
                            <img src="<?= e(baseUrl(UPLOAD_URL . $r['image'])) ?>" alt="" class="rounded" style="width:40px;height:40px;object-fit:cover">
                        <?php else: ?>
                            <span class="rounded bg-body-secondary d-inline-grid" style="width:40px;height:40px;place-items:center"><i class="bi bi-box-seam text-muted"></i></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a class="fw-semibold text-decoration-none" href="view.php?id=<?= (int)$r['id'] ?>"><?= e($r['name']) ?></a>
                        <div class="text-muted small">SKU: <?= e($r['sku']) ?><?= $r['barcode'] ? ' · ' . e($r['barcode']) : '' ?></div>
                    </td>
                    <td><?= e($r['category'] ?? '-') ?></td>
                    <td><?= e($r['supplier'] ?? '-') ?></td>
                    <td class="text-end"><?= e(money($r['purchase_price'])) ?></td>
                    <td class="text-end"><?= e(money($r['selling_price'])) ?></td>
                    <td class="text-end"><?= e(fqty($r['tax_rate'])) ?>%</td>
                    <td class="text-end">
                        <?php $stockClass = (float)$r['quantity'] <= 0 ? 'danger' : ((float)$r['quantity'] <= (float)$r['min_stock'] ? 'warning' : 'success'); ?>
                        <span class="badge text-bg-<?= $stockClass ?>"><?= e(fqty($r['quantity'])) ?> <?= e($r['unit']) ?></span>
                    </td>
                    <td class="text-end table-actions">
                        <a class="btn btn-sm btn-outline-secondary" href="view.php?id=<?= (int)$r['id'] ?>"><i class="bi bi-eye"></i></a>
                        <?php if (can('products.edit')): ?>
                        <button class="btn btn-sm btn-outline-primary"
                                onclick='openProductModal(<?= json_encode($r, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil"></i></button>
                        <?php endif; ?>
                        <?php if (can('products.delete')): ?>
                        <form method="post" action="delete.php" class="d-inline" data-confirm="Delete product <?= e($r['name']) ?>? Only possible without transactions.">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="9" class="text-center text-muted py-4">No products found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="text-muted small"><?= number_format($totalRows) ?> products</span>
        <?= paginate($totalRows, $page, $per, $qs) ?>
    </div>
</div>

<!-- Product modal -->
<div class="modal fade" id="productModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" method="post" action="save.php" enctype="multipart/form-data">
            <?= csrfField() ?>
            <input type="hidden" name="id" id="p_id">
            <div class="modal-header"><h5 class="modal-title" id="p_title">Add Product</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8"><label class="form-label required">Name</label><input class="form-control" name="name" id="p_name" required></div>
                    <div class="col-md-4">
                        <label class="form-label">Category</label>
                        <select class="form-select" name="category_id" id="p_category">
                            <option value="">— None —</option>
                            <?php foreach ($categories as $cc): ?><option value="<?= (int)$cc['id'] ?>"><?= e($cc['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label">SKU <span class="text-muted small">(blank = auto)</span></label><input class="form-control" name="sku" id="p_sku"></div>
                    <div class="col-md-4"><label class="form-label">Barcode</label><input class="form-control" name="barcode" id="p_barcode"></div>
                    <div class="col-md-4">
                        <label class="form-label">Default supplier</label>
                        <select class="form-select" name="supplier_id" id="p_supplier">
                            <option value="">— None —</option>
                            <?php foreach ($suppliers as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label required">Purchase price</label><input class="form-control" type="number" step="0.01" min="0" name="purchase_price" id="p_purchase" required></div>
                    <div class="col-md-3"><label class="form-label required">Selling price</label><input class="form-control" type="number" step="0.01" min="0" name="selling_price" id="p_selling" required></div>
                    <div class="col-md-3"><label class="form-label">Tax rate %</label><input class="form-control" type="number" step="0.01" min="0" name="tax_rate" id="p_tax" value="<?= e(setting('default_tax_rate', '0')) ?>"></div>
                    <div class="col-md-3"><label class="form-label">Unit</label><input class="form-control" name="unit" id="p_unit" value="pcs"></div>
                    <div class="col-md-3" id="p_qty_wrap"><label class="form-label">Opening stock</label><input class="form-control" type="number" step="0.01" min="0" name="opening_qty" id="p_qty" value="0"></div>
                    <div class="col-md-3"><label class="form-label">Min. stock (alert)</label><input class="form-control" type="number" step="0.01" min="0" name="min_stock" id="p_min" value="0"></div>
                    <div class="col-md-6"><label class="form-label">Image</label><input class="form-control" type="file" name="image" accept="image/*"><div class="form-text">JPG/PNG/WEBP/GIF, max 2MB</div></div>
                    <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" id="p_desc" rows="2"></textarea></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('cancel')) ?></button>
                <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i><?= e(t('save')) ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Categories modal -->
<?php if (can('categories.manage')): ?>
<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Categories</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form class="d-flex gap-2 mb-3" method="post" action="save_category.php">
                    <?= csrfField() ?>
                    <input class="form-control" name="name" placeholder="New category name" required>
                    <button class="btn btn-primary flex-shrink-0"><i class="bi bi-plus-lg"></i></button>
                </form>
                <ul class="list-group">
                    <?php foreach ($categories as $cc): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <?= e($cc['name']) ?>
                        <form method="post" action="delete_category.php" data-confirm="Delete category <?= e($cc['name']) ?>?">
                            <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$cc['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$pageScripts = <<<'JS'
function openProductModal(p) {
    p = p || {};
    document.getElementById('p_title').textContent = p.id ? 'Edit Product' : 'Add Product';
    var map = {id:'p_id', name:'p_name', category_id:'p_category', sku:'p_sku', barcode:'p_barcode', supplier_id:'p_supplier',
               purchase_price:'p_purchase', selling_price:'p_selling', tax_rate:'p_tax', unit:'p_unit', min_stock:'p_min', description:'p_desc'};
    Object.keys(map).forEach(function (k) {
        var el = document.getElementById(map[k]);
        if (el) el.value = p[k] != null && p[k] !== '' ? p[k] : (k === 'unit' ? 'pcs' : (k === 'tax_rate' ? el.value : ''));
    });
    document.getElementById('p_qty_wrap').style.display = p.id ? 'none' : '';
    document.getElementById('p_qty').value = 0;
}
JS;
include __DIR__ . '/../includes/footer.php';
?>
