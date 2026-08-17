<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('customers.view');

$id = (int)($_GET['id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM customers WHERE id = ?');
$stmt->execute([$id]);
$c = $stmt->fetch();
if (!$c) { flash('danger', 'Customer not found.'); redirect('customers/index.php'); }

$pageTitle  = $c['name'];
$activeMenu = 'customers';

/* ledger: opening + invoices (debit) - payments (credit) */
$entries = [];
$entries[] = ['date' => substr($c['created_at'], 0, 10), 'type' => 'Opening', 'ref' => $c['code'], 'debit' => (float)$c['opening_balance'], 'credit' => 0, 'link' => null];

$inv = $pdo->prepare("SELECT id, invoice_no, issue_date, total, status FROM invoices WHERE customer_id = ? AND status <> 'cancelled'");
$inv->execute([$id]);
foreach ($inv->fetchAll() as $i) {
    $entries[] = ['date' => $i['issue_date'], 'type' => 'Invoice', 'ref' => $i['invoice_no'], 'debit' => (float)$i['total'], 'credit' => 0, 'link' => 'invoices/view.php?id=' . $i['id']];
}
$pay = $pdo->prepare("SELECT id, payment_date, amount, method, reference FROM payments WHERE customer_id = ? AND type = 'in'");
$pay->execute([$id]);
foreach ($pay->fetchAll() as $p) {
    $entries[] = ['date' => $p['payment_date'], 'type' => 'Payment (' . ucfirst($p['method']) . ')', 'ref' => $p['reference'] ?: 'PMT-' . $p['id'], 'debit' => 0, 'credit' => (float)$p['amount'], 'link' => null];
}
usort($entries, static fn($a, $b) => strtotime($a['date']) <=> strtotime($b['date']));

$totals = $pdo->prepare("SELECT COUNT(*) cnt, COALESCE(SUM(total),0) total, COALESCE(SUM(due),0) due FROM invoices WHERE customer_id = ? AND status <> 'cancelled'");
$totals->execute([$id]);
$stats = $totals->fetch();

include __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="avatar" style="width:54px;height:54px;font-size:1.4rem"><?= e(strtoupper(substr($c['name'], 0, 1))) ?></span>
                    <div>
                        <h5 class="mb-0"><?= e($c['name']) ?></h5>
                        <div class="text-muted small"><?= e($c['code']) ?> · <?= statusBadge($c['status']) ?></div>
                    </div>
                </div>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item px-0"><i class="bi bi-building me-2 text-muted"></i><?= e($c['company_name'] ?: '—') ?></li>
                    <li class="list-group-item px-0"><i class="bi bi-envelope me-2 text-muted"></i><?= e($c['email'] ?: '—') ?></li>
                    <li class="list-group-item px-0"><i class="bi bi-telephone me-2 text-muted"></i><?= e($c['phone'] ?: '—') ?></li>
                    <li class="list-group-item px-0"><i class="bi bi-geo-alt me-2 text-muted"></i><?= e($c['address'] ?: '—') ?></li>
                    <li class="list-group-item px-0"><i class="bi bi-receipt me-2 text-muted"></i>Tax no: <?= e($c['tax_number'] ?: '—') ?></li>
                    <?php if ($c['notes']): ?><li class="list-group-item px-0 text-muted"><?= e($c['notes']) ?></li><?php endif; ?>
                </ul>
                <div class="d-flex gap-2 mt-3 no-print">
                    <a class="btn btn-sm btn-outline-secondary" href="index.php"><i class="bi bi-arrow-left"></i> Back</a>
                    <button class="btn btn-sm btn-outline-primary no-print" onclick="window.print()"><i class="bi bi-printer"></i> Statement</button>
                </div>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-6">
                <div class="card"><div class="card-body text-center">
                    <div class="text-muted small">Total invoiced</div>
                    <div class="fs-5 fw-bold"><?= e(money($stats['total'])) ?></div>
                </div></div>
            </div>
            <div class="col-6">
                <div class="card"><div class="card-body text-center">
                    <div class="text-muted small">Current balance</div>
                    <div class="fs-5 fw-bold <?= (float)$c['balance'] > 0 ? 'text-danger' : 'text-success' ?>"><?= e(money($c['balance'])) ?></div>
                </div></div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Account statement</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Date</th><th>Type</th><th>Reference</th><th class="text-end">Debit</th><th class="text-end">Credit</th><th class="text-end">Balance</th></tr></thead>
                    <tbody>
                    <?php $running = 0; foreach ($entries as $en): $running += $en['debit'] - $en['credit']; ?>
                        <tr>
                            <td><?= e(fdate($en['date'])) ?></td>
                            <td><?= e($en['type']) ?></td>
                            <td><?php if ($en['link']): ?><a href="<?= e(baseUrl($en['link'])) ?>"><?= e($en['ref']) ?></a><?php else: ?><?= e($en['ref']) ?><?php endif; ?></td>
                            <td class="text-end"><?= $en['debit'] > 0 ? e(money($en['debit'])) : '' ?></td>
                            <td class="text-end text-success"><?= $en['credit'] > 0 ? e(money($en['credit'])) : '' ?></td>
                            <td class="text-end fw-semibold"><?= e(money($running)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (count($entries) <= 1): ?><tr><td colspan="6" class="text-center text-muted py-4">No transactions yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
