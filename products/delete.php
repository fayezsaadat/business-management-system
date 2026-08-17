<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();
requirePermission('products.delete');

$id = postInt('id');
if ($id > 0) {
    try {
        $stmt = db()->prepare('SELECT name, image FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $p = $stmt->fetch();
        if ($p) {
            db()->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
            if ($p['image'] && is_file(UPLOAD_DIR . $p['image'])) @unlink(UPLOAD_DIR . $p['image']);
            logActivity('products.delete', "Deleted product #$id ({$p['name']})");
            flash('success', 'Product deleted.');
        }
    } catch (PDOException $ex) {
        flash('danger', 'Cannot delete: product is used in sales/purchases. Consider deactivating it.');
    }
}
redirect('products/index.php');
