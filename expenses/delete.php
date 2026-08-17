<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();
requirePermission('expenses.delete');

$id = postInt('id');
if ($id > 0) {
    $stmt = db()->prepare('SELECT title FROM expenses WHERE id = ?');
    $stmt->execute([$id]);
    $t = $stmt->fetchColumn();
    if ($t !== false) {
        db()->prepare('DELETE FROM expenses WHERE id = ?')->execute([$id]);
        logActivity('expenses.delete', "Deleted expense #$id ($t)");
        flash('success', 'Expense deleted.');
    }
}
redirect('expenses/index.php');
