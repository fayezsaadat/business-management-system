<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('purchases.view');

$id  = (int)($_GET['id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare(
    'SELECT p.*, s.name AS supplier_name, s.email AS supplier_email, s.phone AS supplier_phone, u.name AS buyer
     FROM purchases p JOIN suppliers s ON s.id = p.supplier_id JOIN users u ON u.id = p.user_id WHERE p.id = ?'
);
$stmt->execute([$id]);
$pur = $stmt->fetch();
if (!$pur) { flash('danger', 'Purchase not found.'); redirect('purchases/index.php'); }

$items = $pdo->prepare(
    'SELECT pi.*, pr.name AS product_name, pr.sku, pr.unit FROM purchase_items pi JOIN products pr ON pr.id = pi.product_id WHERE pi.purchase_id = ?'
);
$items->execute([$id]);
$itemRows = $items->fetchAll();

$pays = $pdo->prepare('SELECT p.*, u.name AS by_user FROM payments p LEFT JOIN users u ON u.id = p.user_id WHERE p.purchase_id = ? ORDER BY p.id');
$pays->execute([$id]);
$payRows = $pays->fetchAll();

$hasDue = (float)$pur['due'] > 0 && $pur['status'] !== 'cancelled';
$pageTitle  = $pur['purchase_no'];
$activeMenu = 'purchases';

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <a class="btn btn-sm btn-outline-secondary" href="index.php"><i class="bi bi-arrow-left me-1"></i>Back</a>
    <div class="d-flex gap-2">
        <?php if (can('payments.create') && $hasDue): ?>
        <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#payModal"><i class="bi bi-cash me-1"></i>Pay supplier</button>
        <?php endif; ?>
        <?php if (can('purchases.cancel') && $pur['status'] !== 'cancelled'): ?>
        <form method="post" action="cancel.php" data-confirm="Cancel this purchase? Stock will be removed if available.">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle me-1"></i>Cancel purchase</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between flex-wrap gap-3 mb-4">
                    <div>
                        <h4 class="mb-1"><?= e($pur['purchase_no']) ?></h4>
                        <?= statusBadge($pur['status']) ?>
                        <div class="text-muted small mt-2">
                            Date: <?= e(fdate($pur['purchase_date'])) ?><br>
                            Recorded by: <?= e($pur['buyer']) ?>
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="text-muted small">Supplier</div>
                        <div class="fw-semibold"><?= e($pur['supplier_name']) ?></div>
                        <div class="text-muted small"><?= e($pur['supplier_email'] ?? '') ?><br><?= e($pur['supplier_phone'] ?? '') ?></div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>#</th><th>Product</th><th class="text-end">Qty</th><th class="text-end">Unit cost</th><th class="text-end">Tax</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                        <?php $n = 1; foreach ($itemRows as $it): ?>
                            <tr>
                                <td class="text-muted"><?= $n++ ?></td>
                                <td><?= e($it['product_name']) ?> <span class="text-muted small"><?= e($it['sku']) ?></span></td>
                                <td class="text-end"><?= e(fqty($it['quantity'])) ?> <?= e($it['unit']) ?></td>
                                <td class="text-end"><?= e(money($it['unit_cost'])) ?></td>
                                <td class="text-end"><?= e(money($it['tax_amount'])) ?></td>
                                <td class="text-end fw-semibold"><?= e(money($it['total'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pur['note']): ?>
                    <div class="border rounded p-3 bg-body-tertiary small mt-3"><strong>Note:</strong> <?= e($pur['note']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header">Totals</div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Subtotal</span><strong><?= e(money($pur['subtotal'])) ?></strong></div>
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Tax</span><strong><?= e(money($pur['tax'])) ?></strong></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Discount</span><strong>-<?= e(money($pur['discount'])) ?></strong></div>
                <hr>
                <div class="d-flex justify-content-between fs-5"><span class="fw-bold">Total</span><strong><?= e(money($pur['total'])) ?></strong></div>
                <div class="d-flex justify-content-between text-success"><span>Paid</span><strong><?= e(money($pur['paid'])) ?></strong></div>
                <div class="d-flex justify-content-between text-danger"><span>Due</span><strong><?= e(money($pur['due'])) ?></strong></div>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Payments to supplier</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 small">
                    <thead><tr><th>Date</th><th>Method</th><th class="text-end">Amount</th><th>By</th></tr></thead>
                    <tbody>
                    <?php foreach ($payRows as $p): ?>
                        <tr>
                            <td><?= e(fdate($p['payment_date'])) ?></td>
                            <td><?= e(ucfirst($p['method'])) ?></td>
                            <td class="text-end"><?= e(money($p['amount'])) ?></td>
                            <td class="text-muted"><?= e($p['by_user'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$payRows): ?><tr><td colspan="4" class="text-center text-muted py-3">No payments yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if (can('payments.create') && $hasDue): ?>
<div class="modal fade" id="payModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="<?= e(baseUrl('payments/save.php')) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="purchase_id" value="<?= $id ?>">
            <input type="hidden" name="return" value="<?= e('purchases/view.php?id=' . $id) ?>">
            <div class="modal-header"><h5 class="modal-title">Pay supplier — <?= e($pur['purchase_no']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="alert alert-info small py-2">Outstanding: <strong><?= e(money($pur['due'])) ?></strong></div>
                <div class="mb-3">
                    <label class="form-label required">Amount</label>
                    <input class="form-control" type="number" step="0.01" min="0.01" max="<?= e((string)$pur['due']) ?>" name="amount" value="<?= e((string)$pur['due']) ?>" required>
                </div>
                <div class="row g-3">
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
                </div>
                <div class="mt-3">
                    <label class="form-label">Reference</label>
                    <input class="form-control" name="reference">
                </div>
                <input type="hidden" name="note" value="<?= e('Payment for ' . $pur['purchase_no']) ?>">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('cancel')) ?></button>
                <button class="btn btn-success"><i class="bi bi-check2 me-1"></i>Save payment</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
