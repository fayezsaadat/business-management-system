<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();

$id       = postInt('id');
$name     = (string)post('name');
$sku      = (string)post('sku');
$barcode  = (string)post('barcode');
$catId    = postInt('category_id') ?: null;
$supId    = postInt('supplier_id') ?: null;
$purchase = postFloat('purchase_price');
$selling  = postFloat('selling_price');
$taxRate  = max(0, min(100, postFloat('tax_rate')));
$unit     = (string)post('unit', 'pcs');
$minStock = max(0, postFloat('min_stock'));
$opening  = max(0, postFloat('opening_qty'));
$desc     = (string)post('description');

if ($name === '' || $purchase < 0 || $selling < 0) {
    flash('danger', 'Check the form: name and valid prices are required.');
    redirect('products/index.php');
}

$pdo = db();

/* SKU uniqueness */
if ($sku !== '') {
    $chk = $pdo->prepare('SELECT COUNT(*) FROM products WHERE sku = ? AND id <> ?');
    $chk->execute([$sku, $id]);
    if ($chk->fetchColumn()) { flash('danger', "SKU '$sku' is already in use."); redirect('products/index.php'); }
}

try {
    $image = null;

    if ($id > 0) {
        requirePermission('products.edit');
        $stmt = $pdo->prepare('SELECT image FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $old = $stmt->fetch();
        if (!$old) { flash('danger', 'Product not found.'); redirect('products/index.php'); }
        $image = handleImageUpload('image', $old['image']);

        $pdo->prepare(
            'UPDATE products SET name=?, sku=?, barcode=?, category_id=?, supplier_id=?, purchase_price=?, selling_price=?, tax_rate=?, unit=?, min_stock=?, image=?, description=? WHERE id=?'
        )->execute([$name, $sku, $barcode ?: null, $catId, $supId, $purchase, $selling, $taxRate, $unit, $minStock, $image, $desc ?: null, $id]);
        logActivity('products.update', "Updated product #$id ($name)");
        flash('success', 'Product updated.');
    } else {
        requirePermission('products.create');
        $image = handleImageUpload('image');
        if ($sku === '') {
            $next = (int)$pdo->query('SELECT COALESCE(MAX(id),0)+1 FROM products')->fetchColumn();
            $sku = 'SKU-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
        }
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'INSERT INTO products (name, sku, barcode, category_id, supplier_id, purchase_price, selling_price, tax_rate, unit, min_stock, image, description)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([$name, $sku, $barcode ?: null, $catId, $supId, $purchase, $selling, $taxRate, $unit, $minStock, $image, $desc ?: null]);
        $newId = (int)$pdo->lastInsertId();
        if ($opening > 0) {
            stockMove($newId, $opening, 'opening', null, $purchase, 'Opening stock');
        }
        $pdo->commit();
        logActivity('products.create', "Created product #$newId ($name)");
        flash('success', 'Product created.');
    }
} catch (RuntimeException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', $ex->getMessage());
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('danger', 'Could not save product (duplicate SKU/barcode?).');
}
redirect('products/index.php');
