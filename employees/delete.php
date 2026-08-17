<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();
requirePermission('employees.delete');

$id = postInt('id');
if ($id > 0) {
    $stmt = db()->prepare('SELECT name FROM employees WHERE id = ?');
    $stmt->execute([$id]);
    $name = $stmt->fetchColumn();
    if ($name !== false) {
        db()->prepare('DELETE FROM employees WHERE id = ?')->execute([$id]);
        logActivity('employees.delete', "Deleted employee #$id ($name)");
        flash('success', 'Employee deleted.');
    }
}
redirect('employees/index.php');
