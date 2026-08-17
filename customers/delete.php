<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();
requirePermission('customers.delete');

$id = postInt('id');
if ($id > 0) {
    try {
        $stmt = db()->prepare('SELECT name FROM customers WHERE id = ?');
        $stmt->execute([$id]);
        $name = $stmt->fetchColumn();
        if ($name !== false) {
            db()->prepare('DELETE FROM customers WHERE id = ?')->execute([$id]);
            logActivity('customers.delete', "Deleted customer #$id ($name)");
            flash('success', 'Customer deleted.');
        }
    } catch (PDOException $ex) {
        flash('danger', 'Cannot delete: this customer has related transactions. Set them inactive instead.');
    }
}
redirect('customers/index.php');
