<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();

$id      = postInt('id');
$name    = (string)post('name');
$email   = (string)post('email');
$phone   = (string)post('phone');
$addr    = (string)post('address');
$comp    = (string)post('company_name');
$tax     = (string)post('tax_number');
$status  = post('status') === 'inactive' ? 'inactive' : 'active';
$notes   = (string)post('notes');
$opening = postFloat('opening_balance');

if ($name === '') { flash('danger', 'Name is required.'); redirect('suppliers/index.php'); }
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('danger', 'Invalid email address.'); redirect('suppliers/index.php'); }

$pdo = db();
try {
    if ($id > 0) {
        requirePermission('suppliers.edit');
        $pdo->prepare('UPDATE suppliers SET name=?, email=?, phone=?, address=?, company_name=?, tax_number=?, status=?, notes=? WHERE id=?')
            ->execute([$name, $email ?: null, $phone ?: null, $addr ?: null, $comp ?: null, $tax ?: null, $status, $notes ?: null, $id]);
        logActivity('suppliers.update', "Updated supplier #$id ($name)");
        flash('success', 'Supplier updated.');
    } else {
        requirePermission('suppliers.create');
        $code = nextCode('suppliers', 'SUP-');
        $pdo->prepare('INSERT INTO suppliers (code, name, email, phone, address, company_name, tax_number, opening_balance, balance, status, notes)
                       VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$code, $name, $email ?: null, $phone ?: null, $addr ?: null, $comp ?: null, $tax ?: null, $opening, $opening, $status, $notes ?: null]);
        logActivity('suppliers.create', "Created supplier $code ($name)");
        flash('success', "Supplier $code created.");
    }
} catch (PDOException $ex) {
    flash('danger', 'Could not save supplier. Please try again.');
}
redirect('suppliers/index.php');
