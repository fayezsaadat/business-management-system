<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();
requirePermission('invoices.cancel');

$id  = postInt('id');
$pdo = db();

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('SELECT * FROM invoices WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $inv = $stmt->fetch();
    if (!$inv) throw new RuntimeException('Invoice not found.');
    if ($inv['status'] === 'cancelled') throw new RuntimeException('Invoice is already cancelled.');

    /* return stock */
    $items = $pdo->prepare('SELECT product_id, quantity FROM sale_items WHERE sale_id = ?');
    $items->execute([$inv['sale_id']]);
    foreach ($items->fetchAll() as $it) {
        stockMove((int)$it['product_id'], (float)$it['quantity'], 'sale_cancel', (int)$inv['sale_id'], null, 'Invoice cancel ' . $inv['invoice_no']);
    }

    /* release remaining receivable */
    if ($inv['customer_id'] && (float)$inv['due'] > 0) {
        $pdo->prepare('UPDATE customers SET balance = balance - ? WHERE id = ?')->execute([$inv['due'], $inv['customer_id']]);
    }

    $pdo->prepare('UPDATE invoices SET status = "cancelled", due = 0 WHERE id = ?')->execute([$id]);
    $pdo->commit();

    logActivity('invoices.cancel', "Cancelled invoice {$inv['invoice_no']} (#$id)");
    flash('success', "Invoice {$inv['invoice_no']} cancelled. Stock returned; collected payments stay on the customer ledger as credit.");
} catch (RuntimeException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', $ex->getMessage());
}
redirect('invoices/view.php?id=' . $id);
