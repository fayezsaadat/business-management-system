<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('employees.view');

$pageTitle  = t('employees');
$activeMenu = 'employees';
$pdo = db();

$q    = trim((string)($_GET['q'] ?? ''));
$dept = trim((string)($_GET['dept'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$per  = max(5, (int)setting('items_per_page', '15'));

$where = '1=1';
$args  = [];
if ($q !== '') { $where .= ' AND (name LIKE ? OR code LIKE ? OR position LIKE ?)'; $like = "%$q%"; $args = [$like, $like, $like]; }
if ($dept !== '') { $where .= ' AND department = ?'; $args[] = $dept; }

$count = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE $where");
$count->execute($args);
$totalRows = (int)$count->fetchColumn();

$stmt = $pdo->prepare("SELECT * FROM employees WHERE $where ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$stmt->execute($args);
$rows = $stmt->fetchAll();

$departments = $pdo->query("SELECT DISTINCT department FROM employees WHERE department IS NOT NULL AND department <> '' ORDER BY department")->fetchAll(PDO::FETCH_COLUMN);
$qs = '&q=' . urlencode($q) . '&dept=' . urlencode($dept);

$payroll = (float)$pdo->query("SELECT COALESCE(SUM(salary),0) FROM employees WHERE status='active'")->fetchColumn();

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <span class="text-muted small">Active monthly payroll: <strong><?= e(money($payroll)) ?></strong></span>
</div>
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form class="d-flex flex-wrap gap-2" method="get">
            <input class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Search name, code, position…" style="width:220px">
            <select class="form-select form-select-sm" name="dept" style="width:auto">
                <option value="">All departments</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= e($d) ?>" <?= $dept === $d ? 'selected' : '' ?>><?= e($d) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
        </form>
        <?php if (can('employees.create')): ?>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#empModal" onclick="openEmpModal()"><i class="bi bi-plus-lg me-1"></i><?= e(t('add')) ?></button>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Code</th><th>Employee</th><th>Position</th><th>Department</th><th class="text-end">Salary</th><th>Joined</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="text-muted"><?= e($r['code']) ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar" style="width:34px;height:34px;font-size:.85rem"><?= e(strtoupper(substr($r['name'], 0, 1))) ?></span>
                            <div><a class="fw-semibold text-decoration-none" href="view.php?id=<?= (int)$r['id'] ?>"><?= e($r['name']) ?></a>
                                <div class="text-muted small"><?= e($r['email'] ?? '') ?></div></div>
                        </div>
                    </td>
                    <td><?= e($r['position'] ?? '-') ?></td>
                    <td><?= e($r['department'] ?? '-') ?></td>
                    <td class="text-end"><?= e(money($r['salary'])) ?></td>
                    <td><?= e(fdate($r['joining_date'])) ?></td>
                    <td><?= statusBadge($r['status']) ?></td>
                    <td class="text-end table-actions">
                        <a class="btn btn-sm btn-outline-secondary" href="view.php?id=<?= (int)$r['id'] ?>"><i class="bi bi-eye"></i></a>
                        <?php if (can('employees.edit')): ?>
                        <button class="btn btn-sm btn-outline-primary"
                                onclick='openEmpModal(<?= json_encode($r, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil"></i></button>
                        <?php endif; ?>
                        <?php if (can('employees.delete')): ?>
                        <form method="post" action="delete.php" class="d-inline" data-confirm="Delete employee <?= e($r['name']) ?>?">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">No employees found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="text-muted small"><?= number_format($totalRows) ?> employees</span>
        <?= paginate($totalRows, $page, $per, $qs) ?>
    </div>
</div>

<div class="modal fade" id="empModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" method="post" action="save.php">
            <?= csrfField() ?>
            <input type="hidden" name="id" id="em_id">
            <div class="modal-header"><h5 class="modal-title" id="em_title">Add Employee</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label required">Full name</label><input class="form-control" name="name" id="em_name" required></div>
                    <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" id="em_email"></div>
                    <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" id="em_phone"></div>
                    <div class="col-md-6"><label class="form-label">Address</label><input class="form-control" name="address" id="em_address"></div>
                    <div class="col-md-4"><label class="form-label">Position</label><input class="form-control" name="position" id="em_position" placeholder="e.g. Sales Agent"></div>
                    <div class="col-md-4"><label class="form-label">Department</label><input class="form-control" name="department" id="em_department" list="deptList">
                        <datalist id="deptList"><?php foreach ($departments as $d): ?><option value="<?= e($d) ?>"><?php endforeach; ?></datalist></div>
                    <div class="col-md-4"><label class="form-label">Monthly salary</label><input class="form-control" type="number" step="0.01" min="0" name="salary" id="em_salary" value="0"></div>
                    <div class="col-md-6"><label class="form-label">Joining date</label><input class="form-control" type="date" name="joining_date" id="em_joining"></div>
                    <div class="col-md-6">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" id="em_status">
                            <option value="active">Active</option>
                            <option value="on_leave">On leave</option>
                            <option value="terminated">Terminated</option>
                        </select>
                    </div>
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
function openEmpModal(r) {
    r = r || {};
    document.getElementById('em_title').textContent = r.id ? 'Edit Employee' : 'Add Employee';
    ['id','name','email','phone','address','position','department','salary','joining_date','status'].forEach(function (k) {
        var el = document.getElementById('em_' + k);
        if (el) el.value = r[k] || (k === 'status' ? 'active' : '');
    });
}
JS;
include __DIR__ . '/../includes/footer.php';
?>
