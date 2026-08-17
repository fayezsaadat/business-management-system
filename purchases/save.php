<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('purchases.create');
verifyCsrf();

$supplierId = postInt('supplier_id');
$date       = validDate(post('purchase_date')) ? post('purchase_date') : date('Y-m-d');
$orderDisc  = max(0, postFloat('order_discount'));
$paidInput  = max(0, postFloat('paid_amount'));
$method     = in_array(post('method'), ['cash', 'bank', 'card', 'other'], true) ? post('method') : 'cash';
$note       = (string)post('note');

$prodIds = $_POST['product_id'] ?? [];
$qtys    = $_POST['qty'] ?? [];
$costs   = $_POST['cost'] ?? [];

if ($supplierId <= 0 || !is_array($prodIds) || !$prodIds || count($prodIds) !== count($qtys) || count($prodIds) !== count($costs)) {
    flash('danger', 'Supplier and at least one valid item are required.');
    redirect('purchases/create.php');
}

$pdo = db();
$pdo->beginTransaction();
try {
    $chk = $pdo->prepare("SELECT COUNT(*) FROM suppliers WHERE id = ? AND status='active'");
    $chk->execute([$supplierId]);
    if (!$chk->fetchColumn()) throw new RuntimeException('Selected supplier does not exist.');

    $items = [];
    $subtotal = $taxTotal = 0.0;
    $seen = [];

    foreach ($prodIds as $idx => $pidRaw) {
        $pid = (int)$pidRaw;
        if ($pid <= 0 || isset($seen[$pid])) throw new RuntimeException('Duplicate or invalid product in the item list.');
        $seen[$pid] = true;

        $stmt = $pdo->prepare("SELECT id, name, purchase_price, tax_rate FROM products WHERE id = ? AND status='active' FOR UPDATE");
        $stmt->execute([$pid]);
        $prod = $stmt->fetch();
        if (!$prod) throw new RuntimeException("Product #$pid not found or inactive.");

        $qty  = (is_numeric($qtys[$idx] ?? null) && $qtys[$idx] > 0) ? (float)$qtys[$idx] : throw new RuntimeException('Quantity must be positive.');
        $cost = (is_numeric($costs[$idx] ?? null) && $costs[$idx] >= 0) ? (float)$costs[$idx] : (float)$prod['purchase_price'];

        $rate   = (float)$prod['tax_rate'];
        $net    = $qty * $cost;
        $taxAmt = round($net * $rate / 100, 2);
        $items[] = ['id' => $pid, 'qty' => $qty, 'cost' => $cost, 'rate' => $rate, 'tax' => $taxAmt, 'total' => $net + $taxAmt];
        $subtotal += $net;
        $taxTotal += $taxAmt;
    }

    $grandTotal = round(max(0, $subtotal + $taxTotal - $orderDisc), 2);
    $paid = min($paidInput, $grandTotal);
    $due  = round($grandTotal - $paid, 2);

    $pdo->prepare('INSERT INTO purchases (purchase_no, supplier_id, user_id, purchase_date, subtotal, discount, tax, total, paid, due, status, note)
                   VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([uniqid('TMP-'), $supplierId, (int)$_SESSION['user_id'], $date,
                   round($subtotal, 2), round($orderDisc, 2), round($taxTotal, 2), $grandTotal, 0, $grandTotal, 'pending', $note ?: null]);
    $purchaseId = (int)$pdo->lastInsertId();
    $purchaseNo = docNo(setting('purchase_prefix', 'PUR-'), $purchaseId);
    $pdo->prepare('UPDATE purchases SET purchase_no = ? WHERE id = ?')->execute([$purchaseNo, $purchaseId]);

    $pi = $pdo->prepare('INSERT INTO purchase_items (purchase_id, product_id, quantity, unit_cost, tax_rate, tax_amount, total) VALUES (?,?,?,?,?,?,?)');
    foreach ($items as $it) {
        $pi->execute([$purchaseId, $it['id'], $it['qty'], $it['cost'], $it['rate'], $it['tax'], round($it['total'], 2)]);
        stockMove($it['id'], $it['qty'], 'purchase', $purchaseId, $it['cost'], 'Purchase ' . $purchaseNo);

        /* latest cost becomes the default purchase price */
        $pdo->prepare('UPDATE products SET purchase_price = ? WHERE id = ?')->execute([$it['cost'], $it['id']]);
    }

    if ($paid > 0) {
        $pdo->prepare('INSERT INTO payments (type, purchase_id, supplier_id, method, amount, payment_date, note, user_id) VALUES ("out",?,?,?,?,?,?,?)')
            ->execute([$purchaseId, $supplierId, $method, $paid, $date, 'Payment at purchase', (int)$_SESSION['user_id']]);
        recalcPurchase($purchaseId);
    }
    if ($due > 0) {
        $pdo->prepare('UPDATE suppliers SET balance = balance + ? WHERE id = ?')->execute([$due, $supplierId]);
    }

    $pdo->commit();
    logActivity('purchases.create', "Created purchase $purchaseNo — total $grandTotal (paid $paid)");
    flash('success', "Purchase $purchaseNo saved and stock updated.");
    redirect('purchases/view.php?id=' . $purchaseId);

} catch (RuntimeException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', $ex->getMessage());
    redirect('purchases/create.php');
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', APP_ENV === 'local' ? 'DB error: ' . $ex->getMessage() : 'Could not save the purchase.');
    redirect('purchases/create.php');
}
