<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('suppliers.view');

$pageTitle  = t('suppliers');
$activeMenu = 'suppliers';
$pdo = db();

$q    = trim((string)($_GET['q'] ?? ''));
$fl   = $_GET['filter'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$per  = max(5, (int)setting('items_per_page', '15'));

$where = '1=1';
$args  = [];
if ($q !== '') {
    $where .= ' AND (name LIKE ? OR code LIKE ? OR phone LIKE ? OR email LIKE ? OR company_name LIKE ?)';
    $like = "%$q%";
    $args = array_merge($args, [$like, $like, $like, $like, $like]);
}
if ($fl === 'with_balance') $where .= ' AND balance > 0';
if ($fl === 'inactive')     $where .= " AND status = 'inactive'";

$total = $pdo->prepare("SELECT COUNT(*) FROM suppliers WHERE $where");
$total->execute($args);
$totalRows = (int)$total->fetchColumn();

$stmt = $pdo->prepare("SELECT * FROM suppliers WHERE $where ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$stmt->execute($args);
$rows = $stmt->fetchAll();
$qs = '&q=' . urlencode($q) . '&filter=' . urlencode($fl);

include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form class="d-flex flex-wrap gap-2" method="get">
            <input class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Search suppliers…" style="width:250px">
            <select class="form-select form-select-sm" name="filter" style="width:auto" onchange="this.form.submit()">
                <option value="">All suppliers</option>
                <option value="with_balance" <?= $fl === 'with_balance' ? 'selected' : '' ?>>With payable balance</option>
                <option value="inactive" <?= $fl === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
            <button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
        </form>
        <?php if (can('suppliers.create')): ?>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#supplierModal" onclick="openSupplierModal()">
            <i class="bi bi-plus-lg me-1"></i><?= e(t('add')) ?>
        </button>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Code</th><th>Name</th><th>Phone</th><th>Email</th><th class="text-end">Balance (payable)</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="text-muted"><?= e($r['code']) ?></td>
                    <td><a class="fw-semibold text-decoration-none" href="view.php?id=<?= (int)$r['id'] ?>"><?= e($r['name']) ?></a>
                        <?php if ($r['company_name']): ?><div class="text-muted small"><?= e($r['company_name']) ?></div><?php endif; ?></td>
                    <td><?= e($r['phone'] ?? '-') ?></td>
                    <td><?= e($r['email'] ?? '-') ?></td>
                    <td class="text-end fw-semibold <?= (float)$r['balance'] > 0 ? 'text-danger' : 'text-success' ?>"><?= e(money($r['balance'])) ?></td>
                    <td><?= statusBadge($r['status']) ?></td>
                    <td class="text-end table-actions">
                        <a class="btn btn-sm btn-outline-secondary" href="view.php?id=<?= (int)$r['id'] ?>"><i class="bi bi-eye"></i></a>
                        <?php if (can('suppliers.edit')): ?>
                        <button class="btn btn-sm btn-outline-primary"
                                onclick='openSupplierModal(<?= json_encode($r, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil"></i></button>
                        <?php endif; ?>
                        <?php if (can('suppliers.delete')): ?>
                        <form method="post" action="delete.php" class="d-inline" data-confirm="Delete supplier <?= e($r['name']) ?>? Only possible without transactions.">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No suppliers found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="text-muted small"><?= number_format($totalRows) ?> suppliers</span>
        <?= paginate($totalRows, $page, $per, $qs) ?>
    </div>
</div>

<div class="modal fade" id="supplierModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" method="post" action="save.php">
            <?= csrfField() ?>
            <input type="hidden" name="id" id="s_id">
            <div class="modal-header"><h5 class="modal-title" id="s_title">Add Supplier</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label required">Name</label><input class="form-control" name="name" id="s_name" required></div>
                    <div class="col-md-6"><label class="form-label">Company</label><input class="form-control" name="company_name" id="s_company"></div>
                    <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" id="s_email"></div>
                    <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" id="s_phone"></div>
                    <div class="col-md-8"><label class="form-label">Address</label><input class="form-control" name="address" id="s_address"></div>
                    <div class="col-md-4"><label class="form-label">Tax number</label><input class="form-control" name="tax_number" id="s_tax"></div>
                    <div class="col-md-4" id="s_open_wrap"><label class="form-label">Opening balance</label><input class="form-control" type="number" step="0.01" name="opening_balance" id="s_open" value="0"></div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" id="s_status"><option value="active">Active</option><option value="inactive">Inactive</option></select>
                    </div>
                    <div class="col-12"><label class="form-label">Notes</label><textarea class="form-control" name="notes" id="s_notes" rows="2"></textarea></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('cancel')) ?></button>
                <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i><?= e(t('save')) ?></button>
            </div>
        </form>
    </div>
</div>

<?php
$pageScripts = <<<'JS'
function openSupplierModal(s) {
    s = s || {};
    document.getElementById('s_title').textContent = s.id ? 'Edit Supplier' : 'Add Supplier';
    ['id','name','company_name','email','phone','address','tax_number','status','notes'].forEach(function (k) {
        var elId = {company_name:'s_company', tax_number:'s_tax'}[k] || 's_' + k;
        var el = document.getElementById(elId);
        if (el) el.value = s[k] || (k === 'status' ? 'active' : '');
    });
    document.getElementById('s_open_wrap').style.display = s.id ? 'none' : '';
    document.getElementById('s_open').value = s.id ? 0 : (s.opening_balance || 0);
}
JS;
include __DIR__ . '/../includes/footer.php';
?>
