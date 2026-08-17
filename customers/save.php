<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();

$id     = postInt('id');
$name   = (string)post('name');
$email  = (string)post('email');
$phone  = (string)post('phone');
$addr   = (string)post('address');
$comp   = (string)post('company_name');
$tax    = (string)post('tax_number');
$status = post('status') === 'inactive' ? 'inactive' : 'active';
$notes  = (string)post('notes');
$opening = postFloat('opening_balance');

if ($name === '') { flash('danger', 'Name is required.'); redirect('customers/index.php'); }
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('danger', 'Invalid email address.'); redirect('customers/index.php'); }

$pdo = db();

try {
    if ($id > 0) {
        requirePermission('customers.edit');
        $pdo->prepare('UPDATE customers SET name=?, email=?, phone=?, address=?, company_name=?, tax_number=?, status=?, notes=? WHERE id=?')
            ->execute([$name, $email ?: null, $phone ?: null, $addr ?: null, $comp ?: null, $tax ?: null, $status, $notes ?: null, $id]);
        logActivity('customers.update', "Updated customer #$id ($name)");
        flash('success', 'Customer updated.');
    } else {
        requirePermission('customers.create');
        $code = nextCode('customers', 'CUS-');
        $pdo->prepare('INSERT INTO customers (code, name, email, phone, address, company_name, tax_number, opening_balance, balance, status, notes)
                       VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$code, $name, $email ?: null, $phone ?: null, $addr ?: null, $comp ?: null, $tax ?: null, $opening, $opening, $status, $notes ?: null]);
        logActivity('customers.create', "Created customer $code ($name)");
        flash('success', "Customer $code created.");
    }
} catch (PDOException $ex) {
    flash('danger', 'Could not save customer. Please try again.');
}
redirect('customers/index.php');
