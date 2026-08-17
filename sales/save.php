<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('sales.create');
verifyCsrf();

$customerId = postInt('customer_id') ?: null;
$saleDate   = validDate(post('sale_date')) ? post('sale_date') : date('Y-m-d');
$dueDate    = validDate(post('due_date')) ? post('due_date') : null;
$note       = (string)post('note');
$paidInput  = max(0, postFloat('paid_amount'));
$method     = in_array(post('method'), ['cash', 'bank', 'card', 'other'], true) ? post('method') : 'cash';

$prodIds = $_POST['product_id'] ?? [];
$qtys    = $_POST['qty'] ?? [];
$prices  = $_POST['price'] ?? [];
$discs   = $_POST['discount'] ?? [];

if (!is_array($prodIds) || !$prodIds || count($prodIds) !== count($qtys) || count($prodIds) !== count($prices)) {
    flash('danger', 'Add at least one valid item.');
    redirect('sales/create.php');
}

$pdo = db();
$pdo->beginTransaction();
try {
    if ($customerId) {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE id = ? AND status='active'");
        $chk->execute([$customerId]);
        if (!$chk->fetchColumn()) throw new RuntimeException('Selected customer does not exist.');
    }

    $items = [];
    $subtotal = $discountTotal = $taxTotal = $grandTotal = 0.0;
    $seen = [];

    foreach ($prodIds as $idx => $pidRaw) {
        $pid = (int)$pidRaw;
        if ($pid <= 0 || isset($seen[$pid])) throw new RuntimeException('Duplicate or invalid product in the item list.');
        $seen[$pid] = true;

        $stmt = $pdo->prepare("SELECT id, name, selling_price, purchase_price, tax_rate, quantity FROM products WHERE id = ? AND status='active' FOR UPDATE");
        $stmt->execute([$pid]);
        $prod = $stmt->fetch();
        if (!$prod) throw new RuntimeException("Product #$pid not found or inactive.");

        $qty   = (is_numeric($qtys[$idx] ?? null) && $qtys[$idx] > 0) ? (float)$qtys[$idx] : throw new RuntimeException('Quantity must be positive.');
        if ($qty > (float)$prod['quantity']) throw new RuntimeException("Not enough stock for {$prod['name']} (available: {$prod['quantity']}).");

        /* unit price is a legitimate user input (sellers may negotiate) — validate, don't trust totals */
        $price = (is_numeric($prices[$idx] ?? null) && $prices[$idx] >= 0) ? (float)$prices[$idx] : (float)$prod['selling_price'];
        $disc  = (is_numeric($discs[$idx] ?? null) && $discs[$idx] > 0) ? (float)$discs[$idx] : 0.0;
        $disc  = min($disc, $qty * $price);

        $rate   = (float)$prod['tax_rate'];
        $net    = $qty * $price - $disc;
        $taxAmt = round($net * $rate / 100, 2);
        $total  = $net + $taxAmt;

        $items[] = [
            'id' => $pid, 'qty' => $qty, 'price' => $price, 'disc' => $disc,
            'rate' => $rate, 'tax' => $taxAmt, 'total' => $total,
            'cost' => (float)$prod['purchase_price'], 'name' => $prod['name'],
        ];
        $subtotal      += $qty * $price;
        $discountTotal += $disc;
        $taxTotal      += $taxAmt;
        $grandTotal    += $total;
    }

    $grandTotal = round($grandTotal, 2);
    $paid  = min($paidInput, $grandTotal);
    $due   = round($grandTotal - $paid, 2);
    $status = $due <= 0.00001 ? 'paid' : ($paid > 0 ? 'partial' : 'pending');

    /* ---- sale ---- */
    $pdo->prepare('INSERT INTO sales (sale_no, customer_id, user_id, sale_date, subtotal, discount, tax, total, note) VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute([uniqid('TMP-'), $customerId, (int)$_SESSION['user_id'], $saleDate,
                   round($subtotal - $discountTotal, 2), round($discountTotal, 2), round($taxTotal, 2), $grandTotal, $note ?: null]);
    $saleId = (int)$pdo->lastInsertId();
    $pdo->prepare('UPDATE sales SET sale_no = ? WHERE id = ?')
        ->execute([docNo(setting('sale_prefix', 'SAL-'), $saleId), $saleId]);

    $si = $pdo->prepare('INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, discount_amount, tax_rate, tax_amount, cost_price, total) VALUES (?,?,?,?,?,?,?,?,?)');
    foreach ($items as $it) {
        $si->execute([$saleId, $it['id'], $it['qty'], $it['price'], round($it['disc'], 2), $it['rate'], $it['tax'], $it['cost'], round($it['total'], 2)]);
    }

    /* ---- invoice document ---- */
    $pdo->prepare('INSERT INTO invoices (invoice_no, sale_id, customer_id, issue_date, due_date, total, paid, due, status, notes, terms)
                   VALUES (?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([uniqid('TMP-'), $saleId, $customerId, $saleDate, $dueDate, $grandTotal, 0, $grandTotal, 'pending',
                   $note ?: company()['invoice_notes'] ?? null, company()['invoice_terms'] ?? null]);
    $invoiceId = (int)$pdo->lastInsertId();
    $invoiceNo = docNo(setting('invoice_prefix', 'INV-'), $invoiceId);
    $pdo->prepare('UPDATE invoices SET invoice_no = ? WHERE id = ?')->execute([$invoiceNo, $invoiceId]);

    $ii = $pdo->prepare('INSERT INTO invoice_items (invoice_id, product_id, product_name, quantity, unit_price, discount_amount, tax_rate, tax_amount, total) VALUES (?,?,?,?,?,?,?,?,?)');
    foreach ($items as $it) {
        $ii->execute([$invoiceId, $it['id'], $it['name'], $it['qty'], $it['price'], round($it['disc'], 2), $it['rate'], $it['tax'], round($it['total'], 2)]);
    }

    /* ---- stock out (uses locked quantities fetched above) ---- */
    foreach ($items as $it) {
        stockMove($it['id'], -$it['qty'], 'sale', $saleId, $it['cost'], 'Sale ' . docNo(setting('sale_prefix', 'SAL-'), $saleId));
    }

    /* ---- payment (if any) ---- */
    if ($paid > 0) {
        $pdo->prepare('INSERT INTO payments (type, invoice_id, customer_id, method, amount, payment_date, note, user_id) VALUES ("in",?,?,?,?,?,?,?)')
            ->execute([$invoiceId, $customerId, $method, $paid, $saleDate, 'Payment at sale', (int)$_SESSION['user_id']]);
        recalcInvoice($invoiceId);
    } else {
        $pdo->prepare('UPDATE invoices SET status = ? WHERE id = ?')->execute([$status, $invoiceId]);
    }

    /* ---- customer balance (receivable) ---- */
    if ($customerId && $due > 0) {
        $pdo->prepare('UPDATE customers SET balance = balance + ? WHERE id = ?')->execute([$due, $customerId]);
    }

    $pdo->commit();

    logActivity('sales.create', "Created sale #$saleId / invoice $invoiceNo — total $grandTotal (paid $paid)");
    notifyPermission('payments.view', 'success', 'New sale: ' . $invoiceNo,
        (currentUser()['name'] ?? 'A user') . ' recorded a sale of ' . money($grandTotal), 'invoices/view.php?id=' . $invoiceId);
    flash('success', "Invoice $invoiceNo created (status: $status).");
    redirect('invoices/view.php?id=' . $invoiceId);

} catch (RuntimeException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', $ex->getMessage());
    redirect('sales/create.php');
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', APP_ENV === 'local' ? 'DB error: ' . $ex->getMessage() : 'Could not complete the sale.');
    redirect('sales/create.php');
}
