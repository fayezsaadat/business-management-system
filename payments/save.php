<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('payments.create');
verifyCsrf();

$invoiceId  = postInt('invoice_id');
$purchaseId = postInt('purchase_id');
$amount     = postFloat('amount');
$date       = validDate(post('payment_date')) ? post('payment_date') : date('Y-m-d');
$method     = in_array(post('method'), ['cash', 'bank', 'card', 'other'], true) ? post('method') : 'cash';
$reference  = (string)post('reference');
$note       = (string)post('note');

$return = (string)post('return', 'payments/index.php');
if (preg_match('#^(https?:)?//#', $return) || str_contains($return, '..')) $return = 'payments/index.php';

if ($amount <= 0) {
    flash('danger', 'Amount must be greater than zero.');
    redirect($return);
}

$pdo = db();
$pdo->beginTransaction();
try {
    if ($invoiceId > 0) {
        /* ---- payment against an invoice (money in) ---- */
        $stmt = $pdo->prepare('SELECT * FROM invoices WHERE id = ? FOR UPDATE');
        $stmt->execute([$invoiceId]);
        $inv = $stmt->fetch();
        if (!$inv) throw new RuntimeException('Invoice not found.');
        if ($inv['status'] === 'cancelled') throw new RuntimeException('Cannot pay a cancelled invoice.');
        if ($amount > (float)$inv['due'] + 0.00001) throw new RuntimeException('Amount exceeds the outstanding balance of this invoice.');

        $pdo->prepare('INSERT INTO payments (type, invoice_id, customer_id, method, amount, payment_date, reference, note, user_id) VALUES ("in",?,?,?,?,?,?,?,?)')
            ->execute([$invoiceId, $inv['customer_id'], $method, $amount, $date, $reference ?: null, $note ?: null, (int)$_SESSION['user_id']]);
        recalcInvoice($invoiceId);

        if ($inv['customer_id']) {
            $pdo->prepare('UPDATE customers SET balance = balance - ? WHERE id = ?')->execute([$amount, $inv['customer_id']]);
        }
        logActivity('payments.create', "Payment of $amount received for {$inv['invoice_no']}");
        flash('success', 'Payment recorded and invoice updated.');
    } elseif ($purchaseId > 0) {
        /* ---- payment against a purchase (money out) ---- */
        $stmt = $pdo->prepare('SELECT * FROM purchases WHERE id = ? FOR UPDATE');
        $stmt->execute([$purchaseId]);
        $pur = $stmt->fetch();
        if (!$pur) throw new RuntimeException('Purchase not found.');
        if ($pur['status'] === 'cancelled') throw new RuntimeException('Cannot pay a cancelled purchase.');
        if ($amount > (float)$pur['due'] + 0.00001) throw new RuntimeException('Amount exceeds the outstanding balance of this purchase.');

        $pdo->prepare('INSERT INTO payments (type, purchase_id, supplier_id, method, amount, payment_date, reference, note, user_id) VALUES ("out",?,?,?,?,?,?,?,?)')
            ->execute([$purchaseId, $pur['supplier_id'], $method, $amount, $date, $reference ?: null, $note ?: null, (int)$_SESSION['user_id']]);
        recalcPurchase($purchaseId);
        $pdo->prepare('UPDATE suppliers SET balance = balance - ? WHERE id = ?')->execute([$amount, $pur['supplier_id']]);

        logActivity('payments.create', "Payment of $amount sent for {$pur['purchase_no']}");
        flash('success', 'Supplier payment recorded.');
    } else {
        throw new RuntimeException('Choose an open invoice or purchase to apply this payment to.');
    }

    $pdo->commit();
} catch (RuntimeException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', $ex->getMessage());
}
redirect($return);
