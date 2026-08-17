<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('sales.view');

$pageTitle  = t('sales');
$activeMenu = 'sales';
$pdo = db();

$q      = trim((string)($_GET['q'] ?? ''));
$status = $_GET['status'] ?? '';
$from   = $_GET['from'] ?? '';
$to     = $_GET['to'] ?? '';
$page   = max(1, (int)($_GET['page'] ?? 1));
$per    = max(5, (int)setting('items_per_page', '15'));

$where = '1=1';
$args  = [];
if ($q !== '') {
    $where .= ' AND (i.invoice_no LIKE ? OR c.name LIKE ?)';
    $like = "%$q%";
    $args = [$like, $like];
}
if (in_array($status, ['pending', 'partial', 'paid', 'cancelled'], true)) { $where .= ' AND i.status = ?'; $args[] = $status; }
if (validDate($from)) { $where .= ' AND s.sale_date >= ?'; $args[] = $from; }
if (validDate($to))   { $where .= ' AND s.sale_date <= ?'; $args[] = $to; }

$base = "FROM sales s JOIN invoices i ON i.sale_id = s.id
         LEFT JOIN customers c ON c.id = s.customer_id
         JOIN users u ON u.id = s.user_id WHERE $where";

$total = $pdo->prepare("SELECT COUNT(*) $base");
$total->execute($args);
$totalRows = (int)$total->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT s.id, s.sale_no, s.sale_date, s.total, i.id AS invoice_id, i.invoice_no, i.paid, i.due, i.status,
            COALESCE(c.name, 'Walk-in') AS customer, u.name AS seller
     $base ORDER BY s.id DESC LIMIT $per OFFSET " . (($page - 1) * $per)
);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$qs = '&q=' . urlencode($q) . '&status=' . urlencode($status) . '&from=' . urlencode($from) . '&to=' . urlencode($to);

include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form class="d-flex flex-wrap gap-2" method="get">
            <input class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Invoice no / customer…" style="width:190px">
            <select class="form-select form-select-sm" name="status" style="width:auto">
                <option value="">All statuses</option>
                <?php foreach (['paid', 'partial', 'pending', 'cancelled'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
                <?php endforeach; ?>
            </select>
            <input class="form-control form-control-sm" type="date" name="from" value="<?= e($from) ?>">
            <input class="form-control form-control-sm" type="date" name="to" value="<?= e($to) ?>">
            <button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel"></i></button>
        </form>
        <?php if (can('sales.create')): ?>
        <a class="btn btn-sm btn-primary" href="create.php"><i class="bi bi-plus-lg me-1"></i>New Sale</a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Sale</th><th>Invoice</th><th>Customer</th><th>Date</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Due</th><th>Status</th><th>Seller</th><th class="text-end"></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="text-muted"><?= e($r['sale_no']) ?></td>
                    <td><a class="fw-semibold text-decoration-none" href="<?= e(baseUrl('invoices/view.php?id=' . $r['invoice_id'])) ?>"><?= e($r['invoice_no']) ?></a></td>
                    <td><?= e($r['customer']) ?></td>
                    <td><?= e(fdate($r['sale_date'])) ?></td>
                    <td class="text-end fw-semibold"><?= e(money($r['total'])) ?></td>
                    <td class="text-end text-success"><?= e(money($r['paid'])) ?></td>
                    <td class="text-end <?= (float)$r['due'] > 0 ? 'text-danger fw-semibold' : 'text-muted' ?>"><?= e(money($r['due'])) ?></td>
                    <td><?= statusBadge($r['status']) ?></td>
                    <td class="text-muted small"><?= e($r['seller']) ?></td>
                    <td class="text-end table-actions">
                        <a class="btn btn-sm btn-outline-secondary" href="<?= e(baseUrl('invoices/print.php?id=' . $r['invoice_id'])) ?>" target="_blank" title="<?= e(t('print')) ?>"><i class="bi bi-printer"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="10" class="text-center text-muted py-4">No sales found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="text-muted small"><?= number_format($totalRows) ?> sales</span>
        <?= paginate($totalRows, $page, $per, $qs) ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
