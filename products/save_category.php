<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();
requirePermission('categories.manage');

$name = (string)post('name');
if ($name !== '') {
    try {
        db()->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
        logActivity('categories.create', "Created category: $name");
        flash('success', 'Category added.');
    } catch (PDOException $ex) {
        flash('danger', 'Category already exists.');
    }
}
redirect('products/index.php');
