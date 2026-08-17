<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('employees.view');

$id = (int)($_GET['id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare('SELECT e.*, u.username AS user_account FROM employees e LEFT JOIN users u ON u.id = e.user_id WHERE e.id = ?');
$stmt->execute([$id]);
$emp = $stmt->fetch();
if (!$emp) { flash('danger', 'Employee not found.'); redirect('employees/index.php'); }

/* salary expenses recorded under the Salary category mentioning this employee's code */
$salaryPaid = $pdo->prepare(
    "SELECT e2.expense_date, e2.amount, e2.note FROM expenses e2
     JOIN expense_categories ec ON ec.id = e2.category_id
     WHERE ec.name = 'Salary' AND (e2.title LIKE ? OR e2.note LIKE ?) ORDER BY e2.expense_date DESC LIMIT 24"
);
$like = '%' . $emp['name'] . '%';
$salaryPaid->execute([$like, $like]);
$salaryRows = $salaryPaid->fetchAll();

$pageTitle  = $emp['name'];
$activeMenu = 'employees';

include __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body text-center py-4">
                <span class="avatar mx-auto mb-3" style="width:84px;height:84px;font-size:2rem"><?= e(strtoupper(substr($emp['name'], 0, 1))) ?></span>
                <h5 class="mb-0"><?= e($emp['name']) ?></h5>
                <div class="text-muted"><?= e($emp['position'] ?? '') ?><?= $emp['department'] ? ' · ' . e($emp['department']) : '' ?></div>
                <div class="mt-2"><?= statusBadge($emp['status']) ?></div>
            </div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between"><span>Code</span><strong><?= e($emp['code']) ?></strong></li>
                <li class="list-group-item d-flex justify-content-between"><span>Email</span><strong><?= e($emp['email'] ?? '—') ?></strong></li>
                <li class="list-group-item d-flex justify-content-between"><span>Phone</span><strong><?= e($emp['phone'] ?? '—') ?></strong></li>
                <li class="list-group-item d-flex justify-content-between"><span>Joined</span><strong><?= e(fdate($emp['joining_date'])) ?></strong></li>
                <li class="list-group-item d-flex justify-content-between"><span>Monthly salary</span><strong><?= e(money($emp['salary'])) ?></strong></li>
                <li class="list-group-item d-flex justify-content-between"><span>Login account</span><strong><?= e($emp['user_account'] ?? '—') ?></strong></li>
            </ul>
            <div class="card-body"><a class="btn btn-sm btn-outline-secondary" href="index.php"><i class="bi bi-arrow-left"></i> Back</a></div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Salary payments recorded for this employee</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 small">
                    <thead><tr><th>Date</th><th class="text-end">Amount</th><th>Note</th></tr></thead>
                    <tbody>
                    <?php foreach ($salaryRows as $r): ?>
                        <tr><td><?= e(fdate($r['expense_date'])) ?></td><td class="text-end"><?= e(money($r['amount'])) ?></td><td class="text-muted"><?= e($r['note'] ?? '') ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$salaryRows): ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">
                            No salary payments found. Record them under
                            <a href="<?= e(baseUrl('expenses/index.php')) ?>">Expenses → Salary</a> with the employee name in the title.
                        </td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
