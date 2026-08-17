<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();
requirePermission('categories.manage');

$id = postInt('id');
if ($id > 0) {
    $stmt = db()->prepare('SELECT name FROM categories WHERE id = ?');
    $stmt->execute([$id]);
    $name = $stmt->fetchColumn();
    if ($name !== false) {
        db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]); // products keep category_id -> SET NULL
        logActivity('categories.delete', "Deleted category: $name");
        flash('success', 'Category deleted (products unlinked).');
    }
}
redirect('products/index.php');
