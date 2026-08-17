<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('reports.view');

$pageTitle  = t('reports');
$activeMenu = 'reports';
$pdo = db();

$report = (string)($_GET['report'] ?? 'sales');
$from   = validDate($_GET['from'] ?? null) ? $_GET['from'] : date('Y-m-01');
$to     = validDate($_GET['to'] ?? null) ? $_GET['to'] : date('Y-m-t');

$reportDefs = [
    'sales'      => 'Sales Report',
    'purchases'  => 'Purchases Report',
    'expenses'   => 'Expenses Report',
    'income'     => 'Income Report (money received)',
    'payments'   => 'Payments Report (cash book)',
    'profit_loss'=> 'Profit & Loss',
    'customers'  => 'Customer Balances',
    'suppliers'  => 'Supplier Balances',
    'inventory'  => 'Inventory Valuation',
    'low_stock'  => 'Low Stock Report',
];
if (!isset($reportDefs[$report])) $report = 'sales';

$headers = [];
$rows    = [];
$summary = [];
$moneyCols = [];
$dateFiltered = in_array($report, ['sales','purchases','expenses','income','payments','profit_loss'], true);

switch ($report) {
    case 'sales':
        $stmt = $pdo->prepare(
            "SELECT i.invoice_no, COALESCE(c.name,'Walk-in') cust, s.sale_date, s.subtotal, s.discount, s.tax, s.total, i.paid, i.due, i.status
             FROM sales s JOIN invoices i ON i.sale_id = s.id LEFT JOIN customers c ON c.id = s.customer_id
             WHERE i.status <> 'cancelled' AND s.sale_date BETWEEN ? AND ? ORDER BY s.sale_date"
        );
        $stmt->execute([$from, $to]);
        $headers = ['Invoice', 'Customer', 'Date', 'Subtotal', 'Discount', 'Tax', 'Total', 'Paid', 'Due', 'Status'];
        $moneyCols = [3,4,5,6,7,8];
        $tSales = $tPaid = $tDue = 0;
        foreach ($stmt->fetchAll() as $r) {
            $tSales += (float)$r['total']; $tPaid += (float)$r['paid']; $tDue += (float)$r['due'];
            $rows[] = [$r['invoice_no'], $r['cust'], fdate($r['sale_date']), $r['subtotal'], $r['discount'], $r['tax'], $r['total'], $r['paid'], $r['due'], $r['status']];
        }
        $summary = ['Total sales' => money($tSales), 'Collected' => money($tPaid), 'Outstanding' => money($tDue), 'Invoices' => count($rows)];
        break;

    case 'purchases':
        $stmt = $pdo->prepare(
            "SELECT p.purchase_no, s.name sup, p.purchase_date, p.subtotal, p.tax, p.discount, p.total, p.paid, p.due, p.status
             FROM purchases p JOIN suppliers s ON s.id = p.supplier_id
             WHERE p.status <> 'cancelled' AND p.purchase_date BETWEEN ? AND ? ORDER BY p.purchase_date"
        );
        $stmt->execute([$from, $to]);
        $headers = ['Purchase', 'Supplier', 'Date', 'Subtotal', 'Tax', 'Discount', 'Total', 'Paid', 'Due', 'Status'];
        $moneyCols = [3,4,5,6,7,8];
        $t = 0;
        foreach ($stmt->fetchAll() as $r) {
            $t += (float)$r['total'];
            $rows[] = [$r['purchase_no'], $r['sup'], fdate($r['purchase_date']), $r['subtotal'], $r['tax'], $r['discount'], $r['total'], $r['paid'], $r['due'], $r['status']];
        }
        $summary = ['Total purchases' => money($t), 'Records' => count($rows)];
        break;

    case 'expenses':
        $stmt = $pdo->prepare(
            "SELECT e.expense_date, e.title, ec.name cat, e.payment_method, e.amount
             FROM expenses e JOIN expense_categories ec ON ec.id = e.category_id
             WHERE e.expense_date BETWEEN ? AND ? ORDER BY e.expense_date"
        );
        $stmt->execute([$from, $to]);
        $headers = ['Date', 'Title', 'Category', 'Method', 'Amount'];
        $moneyCols = [4];
        $t = 0;
        foreach ($stmt->fetchAll() as $r) {
            $t += (float)$r['amount'];
            $rows[] = [fdate($r['expense_date']), $r['title'], $r['cat'], ucfirst($r['payment_method']), $r['amount']];
        }
        $summary = ['Total expenses' => money($t), 'Records' => count($rows)];
        break;

    case 'income':
        $stmt = $pdo->prepare(
            "SELECT p.payment_date, COALESCE(c.name,'—') cust, i.invoice_no, p.method, p.reference, p.amount
             FROM payments p LEFT JOIN customers c ON c.id = p.customer_id LEFT JOIN invoices i ON i.id = p.invoice_id
             WHERE p.type = 'in' AND p.payment_date BETWEEN ? AND ? ORDER BY p.payment_date"
        );
        $stmt->execute([$from, $to]);
        $headers = ['Date', 'Customer', 'Invoice', 'Method', 'Reference', 'Amount'];
        $moneyCols = [5];
        $t = 0;
        foreach ($stmt->fetchAll() as $r) {
            $t += (float)$r['amount'];
            $rows[] = [fdate($r['payment_date']), $r['cust'], $r['invoice_no'] ?? '-', ucfirst($r['method']), $r['reference'] ?? '', $r['amount']];
        }
        $summary = ['Total income' => money($t), 'Payments' => count($rows)];
        break;

    case 'payments':
        $stmt = $pdo->prepare(
            "SELECT p.payment_date, p.type, COALESCE(c.name, sup.name, '—') party, i.invoice_no, pu.purchase_no, p.method, p.amount
             FROM payments p
             LEFT JOIN customers c ON c.id = p.customer_id
             LEFT JOIN suppliers sup ON sup.id = p.supplier_id
             LEFT JOIN invoices i ON i.id = p.invoice_id
             LEFT JOIN purchases pu ON pu.id = p.purchase_id
             WHERE p.payment_date BETWEEN ? AND ? ORDER BY p.payment_date"
        );
        $stmt->execute([$from, $to]);
        $headers = ['Date', 'Direction', 'Party', 'Invoice', 'Purchase', 'Method', 'Amount'];
        $moneyCols = [6];
        $tin = $tout = 0;
        foreach ($stmt->fetchAll() as $r) {
            if ($r['type'] === 'in') $tin += (float)$r['amount']; else $tout += (float)$r['amount'];
            $rows[] = [fdate($r['payment_date']), $r['type'], $r['party'], $r['invoice_no'] ?? '-', $r['purchase_no'] ?? '-', ucfirst($r['method']), $r['amount']];
        }
        $summary = ['Money in' => money($tin), 'Money out' => money($tout), 'Net cash flow' => money($tin - $tout)];
        break;

    case 'profit_loss':
        $rev = $pdo->prepare(
            "SELECT COALESCE(SUM(s.total),0) FROM sales s JOIN invoices i ON i.sale_id = s.id
             WHERE i.status <> 'cancelled' AND s.sale_date BETWEEN ? AND ?"
        );
        $rev->execute([$from, $to]);
        $revenue = (float)$rev->fetchColumn();

        $cogs = $pdo->prepare(
            "SELECT COALESCE(SUM(si.cost_price * si.quantity),0) FROM sale_items si
             JOIN sales s ON s.id = si.sale_id JOIN invoices i ON i.sale_id = s.id
             WHERE i.status <> 'cancelled' AND s.sale_date BETWEEN ? AND ?"
        );
        $cogs->execute([$from, $to]);
        $costOfGoods = (float)$cogs->fetchColumn();

        $gross = $revenue - $costOfGoods;

        $exp = $pdo->prepare(
            "SELECT ec.name, SUM(e.amount) total FROM expenses e JOIN expense_categories ec ON ec.id = e.category_id
             WHERE e.expense_date BETWEEN ? AND ? GROUP BY ec.name ORDER BY total DESC"
        );
        $exp->execute([$from, $to]);
        $expRows = $exp->fetchAll();
        $expTotal = array_sum(array_map(static fn($x) => (float)$x['total'], $expRows));

        $net = $gross - $expTotal;
        $headers = ['#', 'Category', 'Amount'];
        $moneyCols = [2];
        foreach ($expRows as $i => $x) $rows[] = [$i + 1, $x['name'], $x['total']];
        $summary = [
            'Revenue' => money($revenue),
            'Cost of goods sold' => money($costOfGoods),
            'Gross profit' => money($gross),
            'Operating expenses' => money($expTotal),
            'NET PROFIT' => money($net),
        ];
        break;

    case 'customers':
        $rowsData = $pdo->query(
            "SELECT c.code, c.name, c.phone,
                    COALESCE((SELECT SUM(i.total) FROM invoices i WHERE i.customer_id = c.id AND i.status <> 'cancelled'),0) invoiced,
                    COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.customer_id = c.id AND p.type='in'),0) paid,
                    c.balance
             FROM customers c ORDER BY c.balance DESC"
        )->fetchAll();
        $headers = ['Code', 'Customer', 'Phone', 'Total invoiced', 'Total paid', 'Balance due'];
        $moneyCols = [3,4,5];
        $tb = 0;
        foreach ($rowsData as $r) {
            $tb += (float)$r['balance'];
            $rows[] = [$r['code'], $r['name'], $r['phone'] ?? '', $r['invoiced'], $r['paid'], $r['balance']];
        }
        $summary = ['Total receivable' => money($tb), 'Customers' => count($rows)];
        break;

    case 'suppliers':
        $rowsData = $pdo->query(
            "SELECT s.code, s.name, s.phone,
                    COALESCE((SELECT SUM(p.total) FROM purchases p WHERE p.supplier_id = s.id AND p.status <> 'cancelled'),0) purchased,
                    COALESCE((SELECT SUM(pay.amount) FROM payments pay WHERE pay.supplier_id = s.id AND pay.type='out'),0) paid,
                    s.balance
             FROM suppliers s ORDER BY s.balance DESC"
        )->fetchAll();
        $headers = ['Code', 'Supplier', 'Phone', 'Total purchased', 'Total paid', 'Balance payable'];
        $moneyCols = [3,4,5];
        $tb = 0;
        foreach ($rowsData as $r) {
            $tb += (float)$r['balance'];
            $rows[] = [$r['code'], $r['name'], $r['phone'] ?? '', $r['purchased'], $r['paid'], $r['balance']];
        }
        $summary = ['Total payable' => money($tb), 'Suppliers' => count($rows)];
        break;

    case 'inventory':
        $rowsData = $pdo->query(
            "SELECT p.sku, p.name, COALESCE(c.name,'—') cat, p.quantity, p.unit, p.purchase_price, p.selling_price,
                    p.quantity * p.purchase_price AS cost_val, p.quantity * p.selling_price AS retail_val
             FROM products p LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.status='active' ORDER BY p.name"
        )->fetchAll();
        $headers = ['SKU', 'Product', 'Category', 'Qty', 'Unit', 'Cost price', 'Selling price', 'Stock value (cost)', 'Stock value (retail)'];
        $moneyCols = [5,6,7,8];
        $tc = $tr = 0;
        foreach ($rowsData as $r) {
            $tc += (float)$r['cost_val']; $tr += (float)$r['retail_val'];
            $rows[] = [$r['sku'], $r['name'], $r['cat'], fqty($r['quantity']), $r['unit'], $r['purchase_price'], $r['selling_price'], round($r['cost_val'], 2), round($r['retail_val'], 2)];
        }
        $summary = ['Stock value (cost)' => money($tc), 'Stock value (retail)' => money($tr), 'Products' => count($rows)];
        break;

    case 'low_stock':
        $rowsData = $pdo->query(
            "SELECT p.sku, p.name, COALESCE(c.name,'—') cat, p.quantity, p.min_stock, p.unit, COALESCE(s.name,'—') supplier
             FROM products p LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN suppliers s ON s.id = p.supplier_id
             WHERE p.status='active' AND p.quantity <= p.min_stock ORDER BY p.quantity"
        )->fetchAll();
        $headers = ['SKU', 'Product', 'Category', 'In stock', 'Minimum', 'Unit', 'Supplier'];
        foreach ($rowsData as $r) {
            $rows[] = [$r['sku'], $r['name'], $r['cat'], fqty($r['quantity']), fqty($r['min_stock']), $r['unit'], $r['supplier']];
        }
        $summary = ['Items needing reorder' => count($rows)];
        break;
}

/* ---------- CSV export ---------- */
if (isset($_GET['export'])) {
    logActivity('reports.export', "Exported $report report ($from → $to)");
    exportCsv($report . '_' . $from . '_' . $to . '.csv', $headers, $rows);
}

include __DIR__ . '/../includes/header.php';
?>
<div class="card mb-4 no-print">
    <div class="card-body">
        <form class="row g-2 align-items-end" method="get">
            <div class="col-md-4 col-12">
                <label class="form-label small mb-1">Report</label>
                <select class="form-select" name="report" onchange="this.form.submit()">
                    <?php foreach ($reportDefs as $k => $lbl): ?>
                        <option value="<?= e($k) ?>" <?= $report === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($dateFiltered): ?>
            <div class="col-md-3 col-6">
                <label class="form-label small mb-1">From</label>
                <input class="form-control" type="date" name="from" value="<?= e($from) ?>">
            </div>
            <div class="col-md-3 col-6">
                <label class="form-label small mb-1">To</label>
                <input class="form-control" type="date" name="to" value="<?= e($to) ?>">
            </div>
            <?php endif; ?>
            <div class="col-auto">
                <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Apply</button>
                <a class="btn btn-outline-secondary" href="?report=<?= e($report) ?>&from=<?= e($from) ?>&to=<?= e($to) ?>&export=1"><i class="bi bi-filetype-csv me-1"></i><?= e(t('export_csv')) ?></a>
                <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer me-1"></i><?= e(t('print')) ?></button>
            </div>
        </form>
    </div>
</div>

<div class="d-none d-print-block mb-3">
    <h4><?= e(company()['name'] ?? APP_NAME) ?></h4>
    <div class="text-muted"><?= e($reportDefs[$report]) ?> — <?= e(fdate($from)) ?> to <?= e(fdate($to)) ?></div>
    <hr>
</div>

<h2 class="h5 mb-3 d-print-none"><?= e($reportDefs[$report]) ?><?= $dateFiltered ? ' — ' . e(fdate($from)) . ' → ' . e(fdate($to)) : '' ?></h2>

<div class="row g-3 mb-4">
    <?php foreach ($summary as $label => $value): ?>
    <div class="col-6 col-md-auto flex-fill">
        <div class="card h-100"><div class="card-body py-3 text-center">
            <div class="text-muted small"><?= e($label) ?></div>
            <div class="fw-bold <?= str_starts_with((string)$value, '-') ? 'text-danger' : '' ?>"><?= e((string)$value) ?></div>
        </div></div>
    </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><?php foreach ($headers as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <?php foreach ($r as $i => $cell): ?>
                        <?php $isNum = in_array($i, $moneyCols, true) && is_numeric($cell); ?>
                        <td class="<?= $isNum ? 'num-col' : '' ?>"><?= $isNum ? e(money((float)$cell)) : e((string)$cell) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="<?= count($headers) ?>" class="text-center text-muted py-4">No data for this report / period.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>.num-col{text-align:right;font-variant-numeric:tabular-nums}</style>
<?php include __DIR__ . '/../includes/footer.php'; ?>
