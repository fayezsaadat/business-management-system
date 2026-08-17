<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('users.view');

$pageTitle  = t('users');
$activeMenu = 'users';
$pdo = db();

$users = $pdo->query(
    'SELECT u.*, r.name AS role_name, e.name AS employee_name
     FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN employees e ON e.id = u.employee_id
     ORDER BY u.id'
)->fetchAll();

$roles     = $pdo->query('SELECT * FROM roles ORDER BY id')->fetchAll();
$employees = $pdo->query('SELECT id, name, code FROM employees ORDER BY name')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span class="text-muted small"><?= count($users) ?> user accounts</span>
        <div class="d-flex gap-2">
            <a class="btn btn-sm btn-outline-secondary" href="logs.php"><i class="bi bi-journal-text me-1"></i><?= e(t('activity_logs')) ?></a>
            <?php if (can('roles.manage')): ?>
            <a class="btn btn-sm btn-outline-secondary" href="roles.php"><i class="bi bi-shield-lock me-1"></i><?= e(t('roles')) ?></a>
            <?php endif; ?>
            <?php if (can('users.create')): ?>
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" onclick="openUserModal()"><i class="bi bi-plus-lg me-1"></i><?= e(t('add')) ?></button>
            <?php endif; ?>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>User</th><th>Username</th><th>Email</th><th>Role</th><th>Employee</th><th>Last login</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar" style="width:34px;height:34px;font-size:.85rem"><?= e(strtoupper(substr($u['name'], 0, 1))) ?></span>
                            <span class="fw-semibold"><?= e($u['name']) ?></span>
                        </div>
                    </td>
                    <td class="text-muted"><?= e($u['username']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="badge text-bg-<?= $u['role_name'] === 'Super Admin' ? 'danger' : 'secondary' ?>"><?= e($u['role_name']) ?></span></td>
                    <td><?= e($u['employee_name'] ?? '—') ?></td>
                    <td class="text-muted small"><?= e($u['last_login'] ?? 'never') ?></td>
                    <td><?= statusBadge($u['status']) ?></td>
                    <td class="text-end table-actions">
                        <?php if (can('users.edit')): ?>
                        <button class="btn btn-sm btn-outline-primary"
                                onclick='openUserModal(<?= json_encode($u, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>)'><i class="bi bi-pencil"></i></button>
                        <form method="post" action="reset_link.php" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                            <button class="btn btn-sm btn-outline-warning" title="Generate reset link"><i class="bi bi-key"></i></button>
                        </form>
                        <?php endif; ?>
                        <?php if (can('users.delete') && (int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                        <form method="post" action="delete.php" class="d-inline" data-confirm="Delete user <?= e($u['username']) ?>?">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (can('users.create') || can('users.edit')): ?>
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="save.php" autocomplete="off">
            <?= csrfField() ?>
            <input type="hidden" name="id" id="u_id">
            <div class="modal-header"><h5 class="modal-title" id="u_title">Add User</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label required">Full name</label><input class="form-control" name="name" id="u_name" required></div>
                    <div class="col-md-6" id="u_user_wrap"><label class="form-label required">Username</label><input class="form-control" name="username" id="u_username" required></div>
                    <div class="col-12"><label class="form-label required">Email</label><input class="form-control" type="email" name="email" id="u_email" required></div>
                    <div class="col-md-6">
                        <label class="form-label required">Role</label>
                        <select class="form-select" name="role_id" id="u_role" required>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= (int)$r['id'] ?>" <?= $r['name'] === 'Super Admin' && !can('roles.manage') ? 'disabled' : '' ?>>
                                    <?= e($r['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Linked employee</label>
                        <select class="form-select" name="employee_id" id="u_employee">
                            <option value="">— none —</option>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?= (int)$emp['id'] ?>"><?= e($emp['name'] . ' — ' . $emp['code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" id="u_status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" id="u_pw_label">Password (min 8 chars)</label>
                        <input class="form-control" type="password" name="password" id="u_password" autocomplete="new-password" minlength="8">
                        <div class="form-text" id="u_pw_hint">Required for new users.</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('cancel')) ?></button>
                <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i><?= e(t('save')) ?></button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php
$pageScripts = <<<'JS'
function openUserModal(u) {
    u = u || {};
    document.getElementById('u_title').textContent = u.id ? 'Edit User' : 'Add User';
    document.getElementById('u_id').value = u.id || '';
    document.getElementById('u_name').value = u.name || '';
    document.getElementById('u_email').value = u.email || '';
    document.getElementById('u_role').value = u.role_id || '';
    document.getElementById('u_employee').value = u.employee_id || '';
    document.getElementById('u_status').value = u.status || 'active';
    var uw = document.getElementById('u_username');
    uw.value = u.username || '';
    uw.readOnly = !!u.id;
    var pw = document.getElementById('u_password');
    pw.required = !u.id;
    document.getElementById('u_pw_hint').textContent = u.id ? 'Leave blank to keep the current password.' : 'Required for new users.';
}
JS;
include __DIR__ . '/../includes/footer.php';
?>
