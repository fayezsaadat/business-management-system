<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('expenses.view');

$pageTitle  = t('expenses');
$activeMenu = 'expenses';
$pdo = db();

$q      = trim((string)($_GET['q'] ?? ''));
$cat    = (int)($_GET['category'] ?? 0);
$from   = $_GET['from'] ?? date('Y-m-01');
$to     = $_GET['to'] ?? date('Y-m-t');
$page   = max(1, (int)($_GET['page'] ?? 1));
$per    = max(5, (int)setting('items_per_page', '15'));

$where = '1=1';
$args  = [];
if ($q !== '') { $where .= ' AND (e.title LIKE ? OR e.reference LIKE ?)'; $like = "%$q%"; $args = [$like, $like]; }
if ($cat > 0)  { $where .= ' AND e.category_id = ?'; $args[] = $cat; }
if (validDate($from)) { $where .= ' AND e.expense_date >= ?'; $args[] = $from; }
if (validDate($to))   { $where .= ' AND e.expense_date <= ?'; $args[] = $to; }

$base = "FROM expenses e JOIN expense_categories ec ON ec.id = e.category_id LEFT JOIN users u ON u.id = e.user_id WHERE $where";

$count = $pdo->prepare("SELECT COUNT(*) $base");
$count->execute($args);
$totalRows = (int)$count->fetchColumn();

$sums = $pdo->prepare("SELECT COALESCE(SUM(e.amount),0) $base");
$sums->execute($args);
$filteredTotal = (float)$sums->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT e.*, ec.name AS category, u.name AS by_user $base ORDER BY e.expense_date DESC, e.id DESC
     LIMIT $per OFFSET " . (($page - 1) * $per)
);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$categories = $pdo->query('SELECT * FROM expense_categories ORDER BY name')->fetchAll();
$qs = '&q=' . urlencode($q) . '&category=' . $cat . '&from=' . urlencode($from) . '&to=' . urlencode($to);

include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form class="d-flex flex-wrap gap-2" method="get">
            <input class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Search title / reference…" style="width:190px">
            <select class="form-select form-select-sm" name="category" style="width:auto">
                <option value="0">All categories</option>
                <?php foreach ($categories as $cc): ?>
                    <option value="<?= (int)$cc['id'] ?>" <?= $cat === (int)$cc['id'] ? 'selected' : '' ?>><?= e($cc['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <input class="form-control form-control-sm" type="date" name="from" value="<?= e($from) ?>">
            <input class="form-control form-control-sm" type="date" name="to" value="<?= e($to) ?>">
            <button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button>
        </form>
        <div class="d-flex align-items-center gap-2">
            <span class="badge text-bg-warning fs-6 py-2"><?= e(money($filteredTotal)) ?></span>
            <?php if (can('expenses.create')): ?>
            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#expCatModal"><i class="bi bi-tags"></i></button>
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#expenseModal" onclick="openExpenseModal()">
                <i class="bi bi-plus-lg me-1"></i>Add expense
            </button>
            <?php endif; ?>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Date</th><th>Title</th><th>Category</th><th>Method</th><th>Reference</th><th class="text-end">Amount</th><th>By</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e(fdate($r['expense_date'])) ?></td>
                    <td class="fw-semibold"><?= e($r['title']) ?><?php if ($r['note']): ?><div class="text-muted small fw-normal"><?= e($r['note']) ?></div><?php endif; ?></td>
                    <td><span class="badge text-bg-secondary"><?= e($r['category']) ?></span></td>
                    <td><?= e(ucfirst($r['payment_method'])) ?></td>
                    <td class="text-muted small"><?= e($r['reference'] ?? '') ?></td>
                    <td class="text-end fw-semibold text-danger"><?= e(money($r['amount'])) ?></td>
                    <td class="text-muted small"><?= e($r['by_user'] ?? '—') ?></td>
                    <td class="text-end table-actions">
                        <?php if (can('expenses.edit')): ?>
                        <button class="btn btn-sm btn-outline-primary"
                                onclick='openExpenseModal(<?= json_encode($r, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil"></i></button>
                        <?php endif; ?>
                        <?php if (can('expenses.delete')): ?>
                        <form method="post" action="delete.php" class="d-inline" data-confirm="Delete expense '<?= e($r['title']) ?>'?">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">No expenses in this period.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="text-muted small"><?= number_format($totalRows) ?> expenses</span>
        <?= paginate($totalRows, $page, $per, $qs) ?>
    </div>
</div>

<?php if (can('expenses.create')): ?>
<!-- Expense modal -->
<div class="modal fade" id="expenseModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="save.php">
            <?= csrfField() ?>
            <input type="hidden" name="id" id="e_id">
            <div class="modal-header"><h5 class="modal-title" id="e_title">Add expense</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label required">Title</label><input class="form-control" name="title" id="e_exp_title" required placeholder="e.g. August office rent"></div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label required">Category</label>
                        <select class="form-select" name="category_id" id="e_category" required>
                            <?php foreach ($categories as $cc): ?><option value="<?= (int)$cc['id'] ?>"><?= e($cc['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required">Amount</label>
                        <input class="form-control" type="number" step="0.01" min="0.01" name="amount" id="e_amount" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required">Date</label>
                        <input class="form-control" type="date" name="expense_date" id="e_date" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Method</label>
                        <select class="form-select" name="payment_method" id="e_method">
                            <option value="cash">Cash</option><option value="bank">Bank transfer</option>
                            <option value="card">Card</option><option value="other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label">Reference</label><input class="form-control" name="reference" id="e_ref"></div>
                    <div class="col-md-6"><label class="form-label">Note</label><input class="form-control" name="note" id="e_note"></div>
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
<div class="modal fade" id="expCatModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Expense categories</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form class="d-flex gap-2 mb-3" method="post" action="save_category.php">
                    <?= csrfField() ?>
                    <input class="form-control" name="name" placeholder="New category" required>
                    <button class="btn btn-primary flex-shrink-0"><i class="bi bi-plus-lg"></i></button>
                </form>
                <ul class="list-group">
                    <?php foreach ($categories as $cc): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <?= e($cc['name']) ?>
                        <form method="post" action="delete_category.php" data-confirm="Delete category <?= e($cc['name']) ?>? (fails if in use)">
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
function openExpenseModal(row) {
    row = row || {};
    document.getElementById('e_title').textContent = row.id ? 'Edit expense' : 'Add expense';
    document.getElementById('e_id').value = row.id || '';
    document.getElementById('e_exp_title').value = row.title || '';
    document.getElementById('e_category').value = row.category_id || '';
    document.getElementById('e_amount').value = row.amount || '';
    document.getElementById('e_date').value = row.expense_date || new Date().toISOString().slice(0, 10);
    document.getElementById('e_method').value = row.payment_method || 'cash';
    document.getElementById('e_ref').value = row.reference || '';
    document.getElementById('e_note').value = row.note || '';
}
JS;
include __DIR__ . '/../includes/footer.php';
?>
