<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();
requirePermission('inventory.adjust');

$productId = postInt('product_id');
$mode      = (string)post('mode');
$qty       = max(0, postFloat('quantity'));
$note      = (string)post('note');

if ($productId <= 0) redirect('inventory/index.php');

$pdo  = db();
$stmt = $pdo->prepare('SELECT id, name, quantity FROM products WHERE id = ?');
$stmt->execute([$productId]);
$product = $stmt->fetch();
if (!$product) { flash('danger', 'Product not found.'); redirect('inventory/index.php'); }

$pdo->beginTransaction();
try {
    if ($mode === 'set') {
        stockSet($productId, $qty, $note ?: 'Manual stock count');
        logActivity('inventory.adjust', "Set stock of #{$productId} ({$product['name']}) to $qty");
        flash('success', 'Stock quantity updated.');
    } elseif ($mode === 'in') {
        if ($qty <= 0) throw new RuntimeException('Quantity must be greater than zero.');
        stockMove($productId, $qty, 'adjustment', null, null, $note ?: 'Manual stock in');
        logActivity('inventory.adjust', "Stock in +$qty for #{$productId} ({$product['name']})");
        flash('success', 'Stock added.');
    } elseif ($mode === 'out') {
        if ($qty <= 0) throw new RuntimeException('Quantity must be greater than zero.');
        if ($qty > (float)$product['quantity']) throw new RuntimeException('Cannot remove more than the current stock.');
        stockMove($productId, -$qty, 'adjustment', null, null, $note ?: 'Manual stock out');
        logActivity('inventory.adjust', "Stock out -$qty for #{$productId} ({$product['name']})");
        flash('success', 'Stock removed.');
    } else {
        throw new RuntimeException('Invalid adjustment type.');
    }
    $pdo->commit();
} catch (RuntimeException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', $ex->getMessage());
}
redirect('inventory/index.php');
