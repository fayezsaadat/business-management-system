<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('payments.view');

$pageTitle  = t('payments');
$activeMenu = 'payments';
$pdo = db();

$q      = trim((string)($_GET['q'] ?? ''));
$type   = $_GET['type'] ?? '';
$method = $_GET['method'] ?? '';
$from   = $_GET['from'] ?? '';
$to     = $_GET['to'] ?? '';
$page   = max(1, (int)($_GET['page'] ?? 1));
$per    = max(5, (int)setting('items_per_page', '15'));

$where = '1=1';
$args  = [];
if ($q !== '') {
    $where .= ' AND (i.invoice_no LIKE ? OR c.name LIKE ? OR sup.name LIKE ? OR p.reference LIKE ?)';
    $like = "%$q%";
    $args = [$like, $like, $like, $like];
}
if (in_array($type, ['in', 'out'], true)) { $where .= ' AND p.type = ?'; $args[] = $type; }
if (in_array($method, ['cash', 'bank', 'card', 'other'], true)) { $where .= ' AND p.method = ?'; $args[] = $method; }
if (validDate($from)) { $where .= ' AND p.payment_date >= ?'; $args[] = $from; }
if (validDate($to))   { $where .= ' AND p.payment_date <= ?'; $args[] = $to; }

$base = "FROM payments p
         LEFT JOIN invoices i ON i.id = p.invoice_id
         LEFT JOIN purchases pu ON pu.id = p.purchase_id
         LEFT JOIN customers c ON c.id = p.customer_id
         LEFT JOIN suppliers sup ON sup.id = p.supplier_id
         LEFT JOIN users u ON u.id = p.user_id WHERE $where";

$count = $pdo->prepare("SELECT COUNT(*) $base");
$count->execute($args);
$totalRows = (int)$count->fetchColumn();

$sums = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN p.type='in' THEN p.amount END),0) in_sum,
                              COALESCE(SUM(CASE WHEN p.type='out' THEN p.amount END),0) out_sum $base");
$sums->execute($args);
$sum = $sums->fetch();

$stmt = $pdo->prepare(
    "SELECT p.*, i.invoice_no, pu.purchase_no, c.name AS customer_name, sup.name AS supplier_name, u.name AS by_user
     $base ORDER BY p.id DESC LIMIT $per OFFSET " . (($page - 1) * $per)
);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$qs = '&q=' . urlencode($q) . '&type=' . urlencode($type) . '&method=' . urlencode($method) . '&from=' . urlencode($from) . '&to=' . urlencode($to);

$openInvoices = $pdo->query(
    "SELECT i.id, i.invoice_no, i.due, COALESCE(c.name,'Walk-in') AS cname
     FROM invoices i LEFT JOIN customers c ON c.id = i.customer_id
     WHERE i.status IN ('pending','partial') ORDER BY i.id DESC LIMIT 200"
)->fetchAll();
$openPurchases = $pdo->query(
    "SELECT pu.id, pu.purchase_no, pu.due, sup.name AS sname
     FROM purchases pu JOIN suppliers sup ON sup.id = pu.supplier_id
     WHERE pu.status IN ('pending','partial') ORDER BY pu.id DESC LIMIT 200"
)->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 mb-4">
    <div class="col-md-6"><div class="card"><div class="card-body stat-card"><span class="stat-icon bg-grad-2"><i class="bi bi-arrow-down-circle"></i></span>
        <div><div class="stat-value text-success"><?= e(money($sum['in_sum'])) ?></div><div class="stat-label">Money in (filtered)</div></div></div></div></div>
    <div class="col-md-6"><div class="card"><div class="card-body stat-card"><span class="stat-icon bg-grad-5"><i class="bi bi-arrow-up-circle"></i></span>
        <div><div class="stat-value text-danger"><?= e(money($sum['out_sum'])) ?></div><div class="stat-label">Money out (filtered)</div></div></div></div></div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form class="d-flex flex-wrap gap-2" method="get">
            <input class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Invoice, name, reference…" style="width:200px">
            <select class="form-select form-select-sm" name="type" style="width:auto">
                <option value="">In + Out</option>
                <option value="in" <?= $type === 'in' ? 'selected' : '' ?>>Money in</option>
                <option value="out" <?= $type === 'out' ? 'selected' : '' ?>>Money out</option>
            </select>
            <select class="form-select form-select-sm" name="method" style="width:auto">
                <option value="">All methods</option>
                <?php foreach (['cash' => 'Cash', 'bank' => 'Bank transfer', 'card' => 'Card', 'other' => 'Other'] as $k => $lbl): ?>
                    <option value="<?= e($k) ?>" <?= $method === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
            </select>
            <input class="form-control form-control-sm" type="date" name="from" value="<?= e($from) ?>">
            <input class="form-control form-control-sm" type="date" name="to" value="<?= e($to) ?>">
            <button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button>
        </form>
        <?php if (can('payments.create')): ?>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#payModal"><i class="bi bi-plus-lg me-1"></i>Record payment</button>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Date</th><th>Direction</th><th>Party</th><th>Linked to</th><th>Method</th><th>Reference</th><th class="text-end">Amount</th><th>By</th><th class="text-end"></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e(fdate($r['payment_date'])) ?></td>
                    <td><span class="badge text-bg-<?= $r['type'] === 'in' ? 'success' : 'danger' ?>"><?= $r['type'] === 'in' ? '↓ in' : '↑ out' ?></span></td>
                    <td><?= e($r['customer_name'] ?? $r['supplier_name'] ?? '—') ?></td>
                    <td>
                        <?php if ($r['invoice_no']): ?>
                            <a href="<?= e(baseUrl('invoices/view.php?id=' . $r['invoice_id'])) ?>"><?= e($r['invoice_no']) ?></a>
                        <?php elseif ($r['purchase_no']): ?>
                            <a href="<?= e(baseUrl('purchases/view.php?id=' . $r['purchase_id'])) ?>"><?= e($r['purchase_no']) ?></a>
                        <?php else: ?><span class="text-muted">On account</span><?php endif; ?>
                    </td>
                    <td><?= e(ucfirst($r['method'])) ?></td>
                    <td class="text-muted small"><?= e($r['reference'] ?? '') ?></td>
                    <td class="text-end fw-semibold <?= $r['type'] === 'in' ? 'text-success' : 'text-danger' ?>">
                        <?= $r['type'] === 'in' ? '+' : '-' ?><?= e(money($r['amount'])) ?>
                    </td>
                    <td class="text-muted small"><?= e($r['by_user'] ?? '—') ?></td>
                    <td class="text-end">
                        <?php if (can('payments.delete')): ?>
                        <form method="post" action="delete.php" class="d-inline" data-confirm="Delete this payment? All balances and invoice status will be recalculated.">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="9" class="text-center text-muted py-4">No payments found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="text-muted small"><?= number_format($totalRows) ?> payments</span>
        <?= paginate($totalRows, $page, $per, $qs) ?>
    </div>
</div>

<?php if (can('payments.create')): ?>
<div class="modal fade" id="payModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="save.php">
            <?= csrfField() ?>
            <div class="modal-header"><h5 class="modal-title">Record payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label required">Apply to</label>
                    <select class="form-select" id="payTargetSel" onchange="payTarget(this.value)">
                        <option value="">— choose —</option>
                        <optgroup label="Open invoices (money in)">
                            <?php foreach ($openInvoices as $oi): ?>
                                <option value="i<?= (int)$oi['id'] ?>"><?= e($oi['invoice_no'] . ' — ' . $oi['cname'] . ' — due ' . money($oi['due'])) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Open purchases (money out)">
                            <?php foreach ($openPurchases as $op): ?>
                                <option value="p<?= (int)$op['id'] ?>"><?= e($op['purchase_no'] . ' — ' . $op['sname'] . ' — due ' . money($op['due'])) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>
                    <input type="hidden" name="invoice_id" id="pay_invoice">
                    <input type="hidden" name="purchase_id" id="pay_purchase">
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label required">Amount</label>
                        <input class="form-control" type="number" step="0.01" min="0.01" name="amount" id="pay_amount" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required">Date</label>
                        <input class="form-control" type="date" name="payment_date" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Method</label>
                        <select class="form-select" name="method">
                            <option value="cash">Cash</option><option value="bank">Bank transfer</option>
                            <option value="card">Card</option><option value="other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Reference</label>
                        <input class="form-control" name="reference" placeholder="Cheque / txn no.">
                    </div>
                </div>
                <div class="mt-3">
                    <label class="form-label">Note</label>
                    <input class="form-control" name="note">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('cancel')) ?></button>
                <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Save payment</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php
$dueMap = [];
foreach ($openInvoices as $oi) $dueMap['i' . $oi['id']] = (float)$oi['due'];
foreach ($openPurchases as $op) $dueMap['p' . $op['id']] = (float)$op['due'];
$pageScripts = 'var DUES = ' . json_encode($dueMap) . ';' . <<<'JS'
function payTarget(v) {
    var inv = document.getElementById('pay_invoice');
    var pur = document.getElementById('pay_purchase');
    inv.value = ''; pur.value = '';
    if (v.charAt(0) === 'i') inv.value = v.substring(1);
    if (v.charAt(0) === 'p') pur.value = v.substring(1);
    if (DUES[v]) document.getElementById('pay_amount').value = DUES[v].toFixed(2);
}
JS;
include __DIR__ . '/../includes/footer.php';
?>
