<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();
if (!can('expenses.create')) { http_response_code(403); exit('403'); }

$name = (string)post('name');
if ($name !== '') {
    try {
        db()->prepare('INSERT INTO expense_categories (name) VALUES (?)')->execute([$name]);
        logActivity('expenses.category_create', "Created expense category: $name");
        flash('success', 'Category added.');
    } catch (PDOException $ex) {
        flash('danger', 'Category already exists.');
    }
}
redirect('expenses/index.php');
