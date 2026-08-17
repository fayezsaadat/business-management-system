<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('customers.view');

$pageTitle  = t('customers');
$activeMenu = 'customers';
$pdo = db();

/* ---- search + filters + pagination ---- */
$q     = trim((string)($_GET['q'] ?? ''));
$fl    = $_GET['filter'] ?? '';
$page  = max(1, (int)($_GET['page'] ?? 1));
$per   = max(5, (int)setting('items_per_page', '15'));

$where = '1=1';
$args  = [];
if ($q !== '') {
    $where .= ' AND (name LIKE ? OR code LIKE ? OR phone LIKE ? OR email LIKE ? OR company_name LIKE ?)';
    $like = "%$q%";
    $args = array_merge($args, [$like, $like, $like, $like, $like]);
}
if ($fl === 'with_balance') $where .= ' AND balance > 0';
if ($fl === 'inactive')     $where .= " AND status = 'inactive'";

$total = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE $where");
$total->execute($args);
$totalRows = (int)$total->fetchColumn();

$stmt = $pdo->prepare("SELECT * FROM customers WHERE $where ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$stmt->execute($args);
$rows = $stmt->fetchAll();
$qs = '&q=' . urlencode($q) . '&filter=' . urlencode($fl);

include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form class="d-flex flex-wrap gap-2" method="get">
            <input class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Search name, code, phone, email…" style="width:250px">
            <select class="form-select form-select-sm" name="filter" style="width:auto" onchange="this.form.submit()">
                <option value="">All customers</option>
                <option value="with_balance" <?= $fl === 'with_balance' ? 'selected' : '' ?>>With outstanding balance</option>
                <option value="inactive" <?= $fl === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
            <button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
        </form>
        <?php if (can('customers.create')): ?>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#customerModal" onclick="openCustomerModal()">
            <i class="bi bi-plus-lg me-1"></i><?= e(t('add')) ?>
        </button>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Code</th><th>Name</th><th>Phone</th><th>Email</th><th class="text-end">Balance</th><th>Status</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="text-muted"><?= e($r['code']) ?></td>
                    <td><a class="fw-semibold text-decoration-none" href="view.php?id=<?= (int)$r['id'] ?>"><?= e($r['name']) ?></a>
                        <?php if ($r['company_name']): ?><div class="text-muted small"><?= e($r['company_name']) ?></div><?php endif; ?>
                    </td>
                    <td><?= e($r['phone'] ?? '-') ?></td>
                    <td><?= e($r['email'] ?? '-') ?></td>
                    <td class="text-end fw-semibold <?= (float)$r['balance'] > 0 ? 'text-danger' : 'text-success' ?>"><?= e(money($r['balance'])) ?></td>
                    <td><?= statusBadge($r['status']) ?></td>
                    <td class="text-end table-actions">
                        <a class="btn btn-sm btn-outline-secondary" href="view.php?id=<?= (int)$r['id'] ?>" title="<?= e(t('view')) ?>"><i class="bi bi-eye"></i></a>
                        <?php if (can('customers.edit')): ?>
                        <button class="btn btn-sm btn-outline-primary" title="<?= e(t('edit')) ?>"
                                onclick='openCustomerModal(<?= json_encode($r, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'>
                            <i class="bi bi-pencil"></i></button>
                        <?php endif; ?>
                        <?php if (can('customers.delete')): ?>
                        <form method="post" action="delete.php" class="d-inline" data-confirm="Delete customer <?= e($r['name']) ?>? This only works when they have no transactions.">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" title="<?= e(t('delete')) ?>"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No customers found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="text-muted small"><?= number_format($totalRows) ?> customers</span>
        <?= paginate($totalRows, $page, $per, $qs) ?>
    </div>
</div>

<!-- Add / Edit modal -->
<div class="modal fade" id="customerModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" method="post" action="save.php">
            <?= csrfField() ?>
            <input type="hidden" name="id" id="c_id">
            <div class="modal-header">
                <h5 class="modal-title" id="c_title">Add Customer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label required">Name</label><input class="form-control" name="name" id="c_name" required></div>
                    <div class="col-md-6"><label class="form-label">Company</label><input class="form-control" name="company_name" id="c_company"></div>
                    <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" id="c_email"></div>
                    <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" id="c_phone"></div>
                    <div class="col-md-8"><label class="form-label">Address</label><input class="form-control" name="address" id="c_address"></div>
                    <div class="col-md-4"><label class="form-label">Tax number</label><input class="form-control" name="tax_number" id="c_tax"></div>
                    <div class="col-md-4" id="c_open_wrap"><label class="form-label">Opening balance</label><input class="form-control" type="number" step="0.01" name="opening_balance" id="c_open" value="0"></div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" id="c_status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="col-12"><label class="form-label">Notes</label><textarea class="form-control" name="notes" id="c_notes" rows="2"></textarea></div>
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
function openCustomerModal(c) {
    c = c || {};
    document.getElementById('c_title').textContent = c.id ? 'Edit Customer' : 'Add Customer';
    ['id','name','company_name','email','phone','address','tax_number','status','notes'].forEach(function (k) {
        var elId = {company_name:'c_company', tax_number:'c_tax'}[k] || 'c_' + k;
        var el = document.getElementById(elId);
        if (el) el.value = c[k] || (k === 'status' ? 'active' : '');
    });
    var openWrap = document.getElementById('c_open_wrap');
    openWrap.style.display = c.id ? 'none' : '';
    document.getElementById('c_open').value = c.id ? 0 : (c.opening_balance || 0);
}
JS;
include __DIR__ . '/../includes/footer.php';
?>
