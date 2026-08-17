<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();
if (!can('expenses.delete')) { http_response_code(403); exit('403'); }

$id = postInt('id');
if ($id > 0) {
    try {
        $stmt = db()->prepare('SELECT name FROM expense_categories WHERE id = ?');
        $stmt->execute([$id]);
        $name = $stmt->fetchColumn();
        if ($name !== false) {
            db()->prepare('DELETE FROM expense_categories WHERE id = ?')->execute([$id]);
            logActivity('expenses.category_delete', "Deleted expense category: $name");
            flash('success', 'Category deleted.');
        }
    } catch (PDOException $ex) {
        flash('danger', 'Cannot delete: category is used by existing expenses.');
    }
}
redirect('expenses/index.php');
