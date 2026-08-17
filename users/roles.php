<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('roles.manage');

$pageTitle  = t('roles');
$activeMenu = 'users';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $roleId = postInt('role_id');
    $perms  = $_POST['perms'] ?? [];

    $stmt = $pdo->prepare('SELECT name FROM roles WHERE id = ?');
    $stmt->execute([$roleId]);
    $roleName = $stmt->fetchColumn();

    if ($roleName === 'Super Admin') {
        flash('warning', 'The Super Admin role always has every permission.');
        redirect('users/roles.php');
    }
    if ($roleName) {
        $valid = $pdo->query('SELECT id FROM permissions')->fetchAll(PDO::FETCH_COLUMN);
        $valid = array_map('intval', $valid);
        $clean = array_values(array_intersect(array_map('intval', (array)$perms), $valid));

        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM role_permissions WHERE role_id = ?')->execute([$roleId]);
        $ins = $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?,?)');
        foreach ($clean as $pid) $ins->execute([$roleId, $pid]);
        $pdo->commit();

        logActivity('roles.update', "Updated permissions for role $roleName (" . count($clean) . ' permissions)');
        flash('success', "Permissions for $roleName updated. Users get them on next login.");
    }
    redirect('users/roles.php?role=' . $roleId);
}

$roles = $pdo->query('SELECT * FROM roles ORDER BY id')->fetchAll();
$sel   = (int)($_GET['role'] ?? ($roles[1]['id'] ?? 2));
$current = null;
foreach ($roles as $r) if ((int)$r['id'] === $sel) $current = $r;

$perms = $pdo->query('SELECT * FROM permissions ORDER BY slug')->fetchAll();
$assigned = [];
if ($current) {
    $stmt = $pdo->prepare('SELECT permission_id FROM role_permissions WHERE role_id = ?');
    $stmt->execute([$sel]);
    $assigned = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/* group permissions by module prefix */
$grouped = [];
foreach ($perms as $p) {
    [$module] = explode('.', $p['slug']);
    $grouped[$module][] = $p;
}

include __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Roles</div>
            <div class="list-group list-group-flush">
                <?php foreach ($roles as $r): ?>
                    <a href="?role=<?= (int)$r['id'] ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= (int)$r['id'] === $sel ? 'active' : '' ?>">
                        <span><strong><?= e($r['name']) ?></strong><br><small class="<?= (int)$r['id'] === $sel ? '' : 'text-muted' ?>"><?= e($r['description'] ?? '') ?></small></span>
                        <span class="badge text-bg-light"><?php $c = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role_id=?'); $c->execute([$r['id']]); echo (int)$c->fetchColumn(); ?> users</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Permissions — <strong><?= e($current['name'] ?? '') ?></strong></span>
                <?php if (($current['name'] ?? '') === 'Super Admin'): ?>
                    <span class="badge text-bg-danger">All permissions — locked</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (($current['name'] ?? '') === 'Super Admin'): ?>
                    <p class="text-muted">The Super Admin role always has every permission and cannot be edited.</p>
                <?php else: ?>
                <form method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="role_id" value="<?= (int)$sel ?>">
                    <div class="row g-3">
                        <?php foreach ($grouped as $module => $list): ?>
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <div class="fw-semibold mb-2 text-capitalize"><?= e($module) ?></div>
                                <?php foreach ($list as $p): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="perms[]" value="<?= (int)$p['id'] ?>"
                                               id="perm<?= (int)$p['id'] ?>" <?= in_array((int)$p['id'], $assigned, true) ? 'checked' : '' ?>>
                                        <label class="form-check-label small" for="perm<?= (int)$p['id'] ?>"><?= e($p['name']) ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button class="btn btn-primary mt-3"><i class="bi bi-check2 me-1"></i>Save permissions</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
