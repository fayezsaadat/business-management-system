<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('payments.delete');
verifyCsrf();

$id = postInt('id');
$return = (string)post('return', 'payments/index.php');
if (preg_match('#^(https?:)?//#', $return) || str_contains($return, '..')) $return = 'payments/index.php';

$pdo = db();
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('SELECT * FROM payments WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    if (!$p) throw new RuntimeException('Payment not found.');

    $amt = (float)$p['amount'];
    $pdo->prepare('DELETE FROM payments WHERE id = ?')->execute([$id]);

    if ($p['invoice_id']) {
        recalcInvoice((int)$p['invoice_id']);
        if ($p['customer_id']) {
            $pdo->prepare('UPDATE customers SET balance = balance + ? WHERE id = ?')->execute([$amt, $p['customer_id']]);
        }
    } elseif ($p['purchase_id']) {
        recalcPurchase((int)$p['purchase_id']);
        if ($p['supplier_id']) {
            $pdo->prepare('UPDATE suppliers SET balance = balance + ? WHERE id = ?')->execute([$amt, $p['supplier_id']]);
        }
    }

    $pdo->commit();
    logActivity('payments.delete', "Deleted payment #$id ($amt)");
    flash('success', 'Payment deleted and balances recalculated.');
} catch (RuntimeException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', $ex->getMessage());
}
redirect($return);
