<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('invoices.view');

$id  = (int)($_GET['id'] ?? 0);
$pdo = db();
$stmt = $pdo->prepare(
    'SELECT i.*, s.sale_no, COALESCE(c.name, "Walk-in") AS customer_name,
            c.email AS customer_email, c.phone AS customer_phone, c.address AS customer_address, c.tax_number AS customer_tax
     FROM invoices i JOIN sales s ON s.id = i.sale_id
     LEFT JOIN customers c ON c.id = i.customer_id WHERE i.id = ?'
);
$stmt->execute([$id]);
$inv = $stmt->fetch();
if (!$inv) exit('Invoice not found.');

$items = $pdo->prepare('SELECT * FROM invoice_items WHERE invoice_id = ?');
$items->execute([$id]);
$itemRows = $items->fetchAll();

$pays = $pdo->prepare('SELECT method, amount, payment_date, reference FROM payments WHERE invoice_id = ? ORDER BY id');
$pays->execute([$id]);
$payRows = $pays->fetchAll();

$company = company();
$logoUrl = !empty($company['logo']) ? baseUrl(UPLOAD_URL . $company['logo']) : null;
$scheme  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$absBase = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '') . baseUrl();

$sub = array_sum(array_map(static fn($r) => (float)$r['unit_price'] * (float)$r['quantity'], $itemRows));
$dsc = array_sum(array_map(static fn($r) => (float)$r['discount_amount'], $itemRows));
$tax = array_sum(array_map(static fn($r) => (float)$r['tax_amount'], $itemRows));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Invoice <?= e($inv['invoice_no']) ?></title>
<style>
    :root { --ink:#1f2937; --muted:#6b7280; --line:#e5e7eb; --brand:#4f46e5; }
    * { box-sizing: border-box; }
    body { font-family: "Segoe UI", Arial, sans-serif; color: var(--ink); margin: 0; background:#f3f4f6; }
    .sheet { max-width: 820px; margin: 24px auto; background: #fff; padding: 44px; box-shadow: 0 2px 18px rgba(0,0,0,.08); border-radius: 8px; }
    .toolbar { max-width: 820px; margin: 18px auto 0; display:flex; gap:8px; justify-content:flex-end; }
    .toolbar button { padding: 8px 16px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; }
    .btn-print { background: var(--brand); color: #fff; }
    .btn-close2 { background: #e5e7eb; color: var(--ink); }
    .hd { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; border-bottom: 3px solid var(--brand); padding-bottom: 18px; }
    .hd img { max-height: 64px; max-width: 180px; object-fit: contain; }
    .hd h1 { margin: 0; font-size: 22px; }
    .hd .meta { color: var(--muted); font-size: 12.5px; line-height: 1.6; text-align: right; }
    .inv-badge { font-size: 26px; letter-spacing: 2px; color: var(--brand); font-weight: 700; }
    .parties { display: flex; justify-content: space-between; gap: 20px; margin: 22px 0; font-size: 13.5px; }
    .parties h3 { font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: var(--muted); margin: 0 0 6px; }
    .parties .box { flex: 1; }
    table.items { width: 100%; border-collapse: collapse; font-size: 13.5px; margin-top: 10px; }
    table.items th { background: #f9fafb; text-align: left; padding: 9px 10px; border: 1px solid var(--line); font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); }
    table.items td { padding: 9px 10px; border: 1px solid var(--line); }
    .num { text-align: right; }
    .totals { width: 300px; margin-left: auto; margin-top: 14px; font-size: 13.5px; }
    .totals div { display: flex; justify-content: space-between; padding: 5px 0; }
    .totals .grand { font-size: 17px; font-weight: 700; border-top: 2px solid var(--brand); padding-top: 8px; margin-top: 4px; }
    .totals .due { color: #dc2626; font-weight: 600; }
    .stamps { margin-top: 16px; font-size: 13px; }
    .stamp { display: inline-block; padding: 4px 14px; border-radius: 999px; font-weight: 700; letter-spacing: .06em; font-size: 12px; border: 2px solid; }
    .stamp.paid { color: #16a34a; border-color: #16a34a; }
    .stamp.partial { color: #0891b2; border-color: #0891b2; }
    .stamp.pending { color: #d97706; border-color: #d97706; }
    .stamp.cancelled { color: #dc2626; border-color: #dc2626; }
    .foot { margin-top: 34px; font-size: 12.5px; color: var(--muted); border-top: 1px solid var(--line); padding-top: 14px; }
    .pays { font-size: 12.5px; margin-top: 12px; }
    @media print {
        body { background: #fff; }
        .sheet { margin: 0; box-shadow: none; border-radius: 0; padding: 20px; max-width: none; }
        .toolbar { display: none; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <button class="btn-print" onclick="window.print()">🖨 Print / Save as PDF</button>
    <button class="btn-close2" onclick="window.close()">Close</button>
</div>
<div class="sheet">
    <div class="hd">
        <div>
            <?php if ($logoUrl): ?><img src="<?= e($absBase . ltrim(UPLOAD_URL . $company['logo'], '/')) ?>" alt="logo"><?php endif; ?>
            <h1><?= e($company['name'] ?? APP_NAME) ?></h1>
            <div style="font-size:12.5px;color:var(--muted);line-height:1.6">
                <?= e($company['address'] ?? '') ?><br>
                <?= e($company['phone'] ?? '') ?> <?= $company['email'] ? '· ' . e($company['email']) : '' ?><br>
                <?= $company['website'] ? e($company['website']) . '<br>' : '' ?>
                <?= $company['tax_number'] ? 'Tax no: ' . e($company['tax_number']) : '' ?>
            </div>
        </div>
        <div class="meta">
            <div class="inv-badge">INVOICE</div>
            <strong style="font-size:15px"><?= e($inv['invoice_no']) ?></strong><br>
            Issue date: <?= e(fdate($inv['issue_date'])) ?><br>
            Due date: <?= e(fdate($inv['due_date'])) ?><br>
            <span class="stamp <?= e($inv['status']) ?>" style="margin-top:6px"><?= e(strtoupper($inv['status'])) ?></span>
        </div>
    </div>

    <div class="parties">
        <div class="box">
            <h3>Bill to</h3>
            <strong><?= e($inv['customer_name']) ?></strong><br>
            <?= e($inv['customer_address'] ?? '') ?><br>
            <?= e($inv['customer_phone'] ?? '') ?> <?= $inv['customer_email'] ? '· ' . e($inv['customer_email']) : '' ?><br>
            <?= $inv['customer_tax'] ? 'Tax no: ' . e($inv['customer_tax']) : '' ?>
        </div>
    </div>

    <table class="items">
        <thead>
            <tr><th style="width:36px">#</th><th>Description</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Discount</th><th class="num">Tax</th><th class="num">Amount</th></tr>
        </thead>
        <tbody>
        <?php $n = 1; foreach ($itemRows as $it): ?>
            <tr>
                <td><?= $n++ ?></td>
                <td><?= e($it['product_name']) ?></td>
                <td class="num"><?= e(fqty($it['quantity'])) ?></td>
                <td class="num"><?= e(money($it['unit_price'])) ?></td>
                <td class="num"><?= e(money($it['discount_amount'])) ?></td>
                <td class="num"><?= e(money($it['tax_amount'])) ?> (<?= e(fqty($it['tax_rate'])) ?>%)</td>
                <td class="num"><strong><?= e(money($it['total'])) ?></strong></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="totals">
        <div><span>Subtotal</span><span><?= e(money($sub)) ?></span></div>
        <div><span>Discount</span><span>-<?= e(money($dsc)) ?></span></div>
        <div><span>Tax</span><span><?= e(money($tax)) ?></span></div>
        <div class="grand"><span>Total</span><span><?= e(money($inv['total'])) ?></span></div>
        <div><span>Paid</span><span><?= e(money($inv['paid'])) ?></span></div>
        <div class="due"><span>Balance due</span><span><?= e(money($inv['due'])) ?></span></div>
    </div>

    <?php if ($payRows): ?>
    <div class="pays">
        <strong>Payments received:</strong>
        <?php foreach ($payRows as $p): ?>
            <?= e(fdate($p['payment_date'])) ?> — <?= e(ucfirst($p['method'])) ?> <?= e(money($p['amount'])) ?><?= $p['reference'] ? ' (' . e($p['reference']) . ')' : '' ?>;
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="foot">
        <?= e($inv['notes'] ?? '') ?><br>
        <em><?= e($inv['terms'] ?? '') ?></em>
    </div>
</div>
</body>
</html>
