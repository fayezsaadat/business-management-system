<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();

$id       = postInt('id');
$title    = (string)post('title');
$catId    = postInt('category_id');
$amount   = postFloat('amount');
$date     = validDate(post('expense_date')) ? post('expense_date') : date('Y-m-d');
$method   = in_array(post('payment_method'), ['cash', 'bank', 'card', 'other'], true) ? post('payment_method') : 'cash';
$reference = (string)post('reference');
$note     = (string)post('note');

if ($title === '' || $catId <= 0 || $amount <= 0) {
    flash('danger', 'Title, category and a positive amount are required.');
    redirect('expenses/index.php');
}

$pdo = db();
$chk = $pdo->prepare('SELECT COUNT(*) FROM expense_categories WHERE id = ?');
$chk->execute([$catId]);
if (!$chk->fetchColumn()) { flash('danger', 'Unknown category.'); redirect('expenses/index.php'); }

if ($id > 0) {
    requirePermission('expenses.edit');
    $pdo->prepare('UPDATE expenses SET category_id=?, title=?, amount=?, expense_date=?, payment_method=?, reference=?, note=? WHERE id=?')
        ->execute([$catId, $title, $amount, $date, $method, $reference ?: null, $note ?: null, $id]);
    logActivity('expenses.update', "Updated expense #$id ($title)");
    flash('success', 'Expense updated.');
} else {
    requirePermission('expenses.create');
    $pdo->prepare('INSERT INTO expenses (category_id, title, amount, expense_date, payment_method, reference, note, user_id) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$catId, $title, $amount, $date, $method, $reference ?: null, $note ?: null, (int)$_SESSION['user_id']]);
    logActivity('expenses.create', "Added expense: $title — $amount");
    flash('success', 'Expense recorded.');
}
redirect('expenses/index.php');
