<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();
requirePermission('purchases.cancel');

$id  = postInt('id');
$pdo = db();

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('SELECT * FROM purchases WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $pur = $stmt->fetch();
    if (!$pur) throw new RuntimeException('Purchase not found.');
    if ($pur['status'] === 'cancelled') throw new RuntimeException('Already cancelled.');

    /* remove the stock again — refuse if items were already sold/used */
    $items = $pdo->prepare(
        'SELECT pi.product_id, pi.quantity, p.quantity AS stock, p.name FROM purchase_items pi JOIN products p ON p.id = pi.product_id WHERE pi.purchase_id = ?'
    );
    $items->execute([$id]);
    foreach ($items->fetchAll() as $it) {
        if ((float)$it['quantity'] > (float)$it['stock'] + 0.00001) {
            throw new RuntimeException("Cannot cancel: {$it['name']} stock already used (available {$it['stock']}, needed {$it['quantity']}).");
        }
    }
    $items->execute([$id]);
    foreach ($items->fetchAll() as $it) {
        stockMove((int)$it['product_id'], -(float)$it['quantity'], 'purchase_cancel', $id, null, 'Purchase cancel ' . $pur['purchase_no']);
    }

    if ((float)$pur['due'] > 0) {
        $pdo->prepare('UPDATE suppliers SET balance = balance - ? WHERE id = ?')->execute([$pur['due'], $pur['supplier_id']]);
    }

    $pdo->prepare('UPDATE purchases SET status = "cancelled", due = 0 WHERE id = ?')->execute([$id]);
    $pdo->commit();

    logActivity('purchases.cancel', "Cancelled purchase {$pur['purchase_no']} (#$id)");
    flash('success', "Purchase {$pur['purchase_no']} cancelled and stock reverted.");
} catch (RuntimeException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', $ex->getMessage());
}
redirect('purchases/view.php?id=' . $id);
