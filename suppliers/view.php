<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('suppliers.view');

$id = (int)($_GET['id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM suppliers WHERE id = ?');
$stmt->execute([$id]);
$s = $stmt->fetch();
if (!$s) { flash('danger', 'Supplier not found.'); redirect('suppliers/index.php'); }

$pageTitle  = $s['name'];
$activeMenu = 'suppliers';

$entries = [];
$entries[] = ['date' => substr($s['created_at'], 0, 10), 'type' => 'Opening', 'ref' => $s['code'], 'debit' => (float)$s['opening_balance'], 'credit' => 0, 'link' => null];

$pur = $pdo->prepare("SELECT id, purchase_no, purchase_date, total FROM purchases WHERE supplier_id = ? AND status <> 'cancelled'");
$pur->execute([$id]);
foreach ($pur->fetchAll() as $p) {
    $entries[] = ['date' => $p['purchase_date'], 'type' => 'Purchase', 'ref' => $p['purchase_no'], 'debit' => (float)$p['total'], 'credit' => 0, 'link' => 'purchases/view.php?id=' . $p['id']];
}
$pay = $pdo->prepare("SELECT id, payment_date, amount, method, reference FROM payments WHERE supplier_id = ? AND type = 'out'");
$pay->execute([$id]);
foreach ($pay->fetchAll() as $p) {
    $entries[] = ['date' => $p['payment_date'], 'type' => 'Payment (' . ucfirst($p['method']) . ')', 'ref' => $p['reference'] ?: 'PMT-' . $p['id'], 'debit' => 0, 'credit' => (float)$p['amount'], 'link' => null];
}
usort($entries, static fn($a, $b) => strtotime($a['date']) <=> strtotime($b['date']));

$totals = $pdo->prepare("SELECT COUNT(*) cnt, COALESCE(SUM(total),0) total, COALESCE(SUM(due),0) due FROM purchases WHERE supplier_id = ? AND status <> 'cancelled'");
$totals->execute([$id]);
$stats = $totals->fetch();

/* products supplied */
$prods = $pdo->prepare('SELECT id, name, sku, quantity FROM products WHERE supplier_id = ? ORDER BY name LIMIT 20');
$prods->execute([$id]);
$prodRows = $prods->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="avatar" style="width:54px;height:54px;font-size:1.4rem"><?= e(strtoupper(substr($s['name'], 0, 1))) ?></span>
                    <div><h5 class="mb-0"><?= e($s['name']) ?></h5>
                        <div class="text-muted small"><?= e($s['code']) ?> · <?= statusBadge($s['status']) ?></div></div>
                </div>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item px-0"><i class="bi bi-building me-2 text-muted"></i><?= e($s['company_name'] ?: '—') ?></li>
                    <li class="list-group-item px-0"><i class="bi bi-envelope me-2 text-muted"></i><?= e($s['email'] ?: '—') ?></li>
                    <li class="list-group-item px-0"><i class="bi bi-telephone me-2 text-muted"></i><?= e($s['phone'] ?: '—') ?></li>
                    <li class="list-group-item px-0"><i class="bi bi-geo-alt me-2 text-muted"></i><?= e($s['address'] ?: '—') ?></li>
                    <li class="list-group-item px-0"><i class="bi bi-receipt me-2 text-muted"></i>Tax no: <?= e($s['tax_number'] ?: '—') ?></li>
                    <?php if ($s['notes']): ?><li class="list-group-item px-0 text-muted"><?= e($s['notes']) ?></li><?php endif; ?>
                </ul>
                <a class="btn btn-sm btn-outline-secondary mt-2" href="index.php"><i class="bi bi-arrow-left"></i> Back</a>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-6"><div class="card"><div class="card-body text-center">
                <div class="text-muted small">Total purchased</div><div class="fs-5 fw-bold"><?= e(money($stats['total'])) ?></div></div></div></div>
            <div class="col-6"><div class="card"><div class="card-body text-center">
                <div class="text-muted small">Balance payable</div>
                <div class="fs-5 fw-bold <?= (float)$s['balance'] > 0 ? 'text-danger' : 'text-success' ?>"><?= e(money($s['balance'])) ?></div></div></div></div>
        </div>
        <div class="card mt-4">
            <div class="card-header">Products supplied</div>
            <ul class="list-group list-group-flush small">
                <?php foreach ($prodRows as $p): ?>
                    <li class="list-group-item d-flex justify-content-between">
                        <a href="<?= e(baseUrl('products/view.php?id=' . $p['id'])) ?>"><?= e($p['name']) ?></a>
                        <span class="text-muted"><?= e($p['sku']) ?> · <?= e(fqty($p['quantity'])) ?> in stock</span>
                    </li>
                <?php endforeach; ?>
                <?php if (!$prodRows): ?><li class="list-group-item text-muted text-center py-3">No products linked.</li><?php endif; ?>
            </ul>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Account statement</span>
                <button class="btn btn-sm btn-outline-primary no-print" onclick="window.print()"><i class="bi bi-printer"></i></button>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Date</th><th>Type</th><th>Reference</th><th class="text-end">Purchases</th><th class="text-end">Paid</th><th class="text-end">Balance</th></tr></thead>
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
