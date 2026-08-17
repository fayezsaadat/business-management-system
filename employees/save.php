<?php
require_once __DIR__ . '/../includes/auth.php';
verifyCsrf();

$id       = postInt('id');
$name     = (string)post('name');
$email    = (string)post('email');
$phone    = (string)post('phone');
$address  = (string)post('address');
$position = (string)post('position');
$dept     = (string)post('department');
$salary   = max(0, postFloat('salary'));
$joining  = validDate(post('joining_date')) ? post('joining_date') : null;
$status   = in_array(post('status'), ['active', 'on_leave', 'terminated'], true) ? post('status') : 'active';

if ($name === '') { flash('danger', 'Name is required.'); redirect('employees/index.php'); }
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('danger', 'Invalid email.'); redirect('employees/index.php'); }

$pdo = db();
try {
    if ($id > 0) {
        requirePermission('employees.edit');
        $pdo->prepare('UPDATE employees SET name=?, email=?, phone=?, address=?, position=?, department=?, salary=?, joining_date=?, status=? WHERE id=?')
            ->execute([$name, $email ?: null, $phone ?: null, $address ?: null, $position ?: null, $dept ?: null, $salary, $joining, $status, $id]);
        logActivity('employees.update', "Updated employee #$id ($name)");
        flash('success', 'Employee updated.');
    } else {
        requirePermission('employees.create');
        $code = nextCode('employees', 'EMP-');
        $pdo->prepare('INSERT INTO employees (code, name, email, phone, address, position, department, salary, joining_date, status)
                       VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([$code, $name, $email ?: null, $phone ?: null, $address ?: null, $position ?: null, $dept ?: null, $salary, $joining, $status]);
        logActivity('employees.create', "Created employee $code ($name)");
        flash('success', "Employee $code created.");
    }
} catch (PDOException $ex) {
    flash('danger', 'Could not save employee.');
}
redirect('employees/index.php');
