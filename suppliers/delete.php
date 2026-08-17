<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();
requirePermission('suppliers.delete');

$id = postInt('id');
if ($id > 0) {
    try {
        $stmt = db()->prepare('SELECT name FROM suppliers WHERE id = ?');
        $stmt->execute([$id]);
        $name = $stmt->fetchColumn();
        if ($name !== false) {
            db()->prepare('DELETE FROM suppliers WHERE id = ?')->execute([$id]);
            logActivity('suppliers.delete', "Deleted supplier #$id ($name)");
            flash('success', 'Supplier deleted.');
        }
    } catch (PDOException $ex) {
        flash('danger', 'Cannot delete: this supplier has related transactions. Set them inactive instead.');
    }
}
redirect('suppliers/index.php');
