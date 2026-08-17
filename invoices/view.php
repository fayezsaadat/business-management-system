<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('invoices.view');

$id  = (int)($_GET['id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare(
    'SELECT i.*, s.sale_no, s.sale_date, s.user_id, COALESCE(c.name, "Walk-in") AS customer_name,
            c.email AS customer_email, c.phone AS customer_phone, c.address AS customer_address, u.name AS seller
     FROM invoices i
     JOIN sales s ON s.id = i.sale_id
     LEFT JOIN customers c ON c.id = i.customer_id
     JOIN users u ON u.id = s.user_id
     WHERE i.id = ?'
);
$stmt->execute([$id]);
$inv = $stmt->fetch();
if (!$inv) { flash('danger', 'Invoice not found.'); redirect('invoices/index.php'); }

$items = $pdo->prepare('SELECT * FROM invoice_items WHERE invoice_id = ?');
$items->execute([$id]);
$itemRows = $items->fetchAll();

$pays = $pdo->prepare('SELECT p.*, u.name AS by_user FROM payments p LEFT JOIN users u ON u.id = p.user_id WHERE p.invoice_id = ? ORDER BY p.id');
$pays->execute([$id]);
$payRows = $pays->fetchAll();

$company    = company();
$custHasDue = (float)$inv['due'] > 0 && $inv['status'] !== 'cancelled';

$pageTitle  = $inv['invoice_no'];
$activeMenu = 'invoices';

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3 no-print">
    <a class="btn btn-sm btn-outline-secondary" href="index.php"><i class="bi bi-arrow-left me-1"></i>Back to invoices</a>
    <div class="d-flex gap-2">
        <a class="btn btn-sm btn-outline-primary" href="print.php?id=<?= $id ?>" target="_blank"><i class="bi bi-printer me-1"></i>Print / PDF</a>
        <?php if (can('payments.create') && $custHasDue): ?>
        <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#payModal"><i class="bi bi-cash me-1"></i>Record payment</button>
        <?php endif; ?>
        <?php if (can('invoices.cancel') && $inv['status'] !== 'cancelled'): ?>
        <form method="post" action="cancel.php" data-confirm="Cancel this invoice? Stock will be returned and balances adjusted.">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle me-1"></i>Cancel invoice</button>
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
                        <h4 class="mb-1"><?= e($inv['invoice_no']) ?></h4>
                        <?= statusBadge($inv['status']) ?>
                        <div class="text-muted small mt-2">
                            Issued: <?= e(fdate($inv['issue_date'])) ?><br>
                            Due: <?= e(fdate($inv['due_date'])) ?><br>
                            Seller: <?= e($inv['seller']) ?> · <?= e($inv['sale_no']) ?>
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="text-muted small">Billed to</div>
                        <div class="fw-semibold"><?= e($inv['customer_name']) ?></div>
                        <div class="text-muted small">
                            <?= e($inv['customer_email'] ?? '') ?><br>
                            <?= e($inv['customer_phone'] ?? '') ?><br>
                            <?= e($inv['customer_address'] ?? '') ?>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>#</th><th>Product</th><th class="text-end">Qty</th><th class="text-end">Price</th><th class="text-end">Discount</th><th class="text-end">Tax</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                        <?php $n = 1; foreach ($itemRows as $it): ?>
                            <tr>
                                <td class="text-muted"><?= $n++ ?></td>
                                <td><?= e($it['product_name']) ?></td>
                                <td class="text-end"><?= e(fqty($it['quantity'])) ?></td>
                                <td class="text-end"><?= e(money($it['unit_price'])) ?></td>
                                <td class="text-end"><?= e(money($it['discount_amount'])) ?></td>
                                <td class="text-end"><?= e(money($it['tax_amount'])) ?> <span class="text-muted small">(<?= e(fqty($it['tax_rate'])) ?>%)</span></td>
                                <td class="text-end fw-semibold"><?= e(money($it['total'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($inv['notes']): ?>
                    <div class="border rounded p-3 bg-body-tertiary small mt-3"><strong>Notes:</strong> <?= e($inv['notes']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header">Totals</div>
            <div class="card-body">
                <?php
                $sub = array_sum(array_map(static fn($r) => (float)$r['unit_price'] * (float)$r['quantity'], $itemRows));
                $dsc = array_sum(array_map(static fn($r) => (float)$r['discount_amount'], $itemRows));
                $tax = array_sum(array_map(static fn($r) => (float)$r['tax_amount'], $itemRows));
                ?>
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Subtotal</span><strong><?= e(money($sub)) ?></strong></div>
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Discount</span><strong>-<?= e(money($dsc)) ?></strong></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Tax</span><strong><?= e(money($tax)) ?></strong></div>
                <hr>
                <div class="d-flex justify-content-between fs-5"><span class="fw-bold">Total</span><strong><?= e(money($inv['total'])) ?></strong></div>
                <div class="d-flex justify-content-between text-success"><span>Paid</span><strong><?= e(money($inv['paid'])) ?></strong></div>
                <div class="d-flex justify-content-between text-danger"><span>Due</span><strong><?= e(money($inv['due'])) ?></strong></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Payments</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 small">
                    <thead><tr><th>Date</th><th>Method</th><th class="text-end">Amount</th><th>By</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($payRows as $p): ?>
                        <tr>
                            <td><?= e(fdate($p['payment_date'])) ?></td>
                            <td><?= e(ucfirst($p['method'])) ?><?= $p['reference'] ? ' · ' . e($p['reference']) : '' ?></td>
                            <td class="text-end"><?= e(money($p['amount'])) ?></td>
                            <td class="text-muted"><?= e($p['by_user'] ?? '—') ?></td>
                            <td class="text-end">
                                <?php if (can('payments.delete') && $inv['status'] !== 'cancelled'): ?>
                                <form method="post" action="<?= e(baseUrl('payments/delete.php')) ?>" data-confirm="Delete this payment? Balances will be recalculated.">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                    <input type="hidden" name="return" value="<?= e('invoices/view.php?id=' . $id) ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$payRows): ?><tr><td colspan="5" class="text-center text-muted py-3">No payments recorded.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if (can('payments.create') && $custHasDue): ?>
<div class="modal fade" id="payModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="<?= e(baseUrl('payments/save.php')) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="invoice_id" value="<?= $id ?>">
            <input type="hidden" name="return" value="<?= e('invoices/view.php?id=' . $id) ?>">
            <div class="modal-header"><h5 class="modal-title">Record payment — <?= e($inv['invoice_no']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="alert alert-info small py-2">Outstanding amount: <strong><?= e(money($inv['due'])) ?></strong></div>
                <div class="mb-3">
                    <label class="form-label required">Amount</label>
                    <input class="form-control" type="number" step="0.01" min="0.01" max="<?= e((string)$inv['due']) ?>" name="amount" value="<?= e((string)$inv['due']) ?>" required>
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
                    <input class="form-control" name="reference" placeholder="Cheque / transaction no.">
                </div>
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
