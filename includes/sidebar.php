<?php
/** Sidebar navigation — permission-aware. Expects optional $activeMenu. */
$active = $activeMenu ?? '';
$uri    = $_SERVER['REQUEST_URI'] ?? '';
$menu = [
    ['section' => 'Main'],
    ['key' => 'dashboard', 'label' => t('dashboard'), 'icon' => 'bi-speedometer2', 'url' => 'dashboard/index.php', 'perm' => 'dashboard.view'],
    ['section' => 'Sales'],
    ['key' => 'sales', 'label' => t('sales'), 'icon' => 'bi-cart3', 'url' => 'sales/index.php', 'perm' => 'sales.view'],
    ['key' => 'invoices', 'label' => t('invoices'), 'icon' => 'bi-receipt', 'url' => 'invoices/index.php', 'perm' => 'invoices.view'],
    ['key' => 'payments', 'label' => t('payments'), 'icon' => 'bi-cash-coin', 'url' => 'payments/index.php', 'perm' => 'payments.view'],
    ['key' => 'customers', 'label' => t('customers'), 'icon' => 'bi-people', 'url' => 'customers/index.php', 'perm' => 'customers.view'],
    ['section' => 'Purchasing'],
    ['key' => 'purchases', 'label' => t('purchases'), 'icon' => 'bi-bag', 'url' => 'purchases/index.php', 'perm' => 'purchases.view'],
    ['key' => 'expenses', 'label' => t('expenses'), 'icon' => 'bi-wallet2', 'url' => 'expenses/index.php', 'perm' => 'expenses.view'],
    ['key' => 'suppliers', 'label' => t('suppliers'), 'icon' => 'bi-truck', 'url' => 'suppliers/index.php', 'perm' => 'suppliers.view'],
    ['section' => 'Catalog'],
    ['key' => 'products', 'label' => t('products'), 'icon' => 'bi-box-seam', 'url' => 'products/index.php', 'perm' => 'products.view'],
    ['key' => 'inventory', 'label' => t('inventory'), 'icon' => 'bi-clipboard-data', 'url' => 'inventory/index.php', 'perm' => 'inventory.view'],
    ['section' => 'Organization'],
    ['key' => 'employees', 'label' => t('employees'), 'icon' => 'bi-person-badge', 'url' => 'employees/index.php', 'perm' => 'employees.view'],
    ['key' => 'users', 'label' => t('users'), 'icon' => 'bi-person-gear', 'url' => 'users/index.php', 'perm' => 'users.view'],
    ['section' => 'System'],
    ['key' => 'reports', 'label' => t('reports'), 'icon' => 'bi-graph-up', 'url' => 'reports/index.php', 'perm' => 'reports.view'],
    ['key' => 'settings', 'label' => t('settings'), 'icon' => 'bi-gear', 'url' => 'settings/index.php', 'perm' => 'settings.manage'],
];
?>
<aside class="app-sidebar" id="appSidebar">
    <a class="sidebar-brand d-flex align-items-center gap-2 px-3 py-3 text-decoration-none" href="<?= e(baseUrl('dashboard/index.php')) ?>">
        <?php if ($logoUrl): ?>
            <img src="<?= e($logoUrl) ?>" alt="logo" class="sidebar-logo">
        <?php else: ?>
            <img src="<?= e(baseUrl('assets/img/logo.svg')) ?>" alt="Bizora" class="brand-logo">
        <?php endif; ?>
        <span class="fw-bold text-truncate"><?= e($company['name'] ?? APP_NAME) ?></span>
    </a>
    <nav class="sidebar-nav px-2">
        <ul class="list-unstyled mb-4">
            <?php foreach ($menu as $item): ?>
                <?php if (isset($item['section'])): ?>
                    <li class="sidebar-section"><?= e($item['section']) ?></li>
                    <?php continue; ?>
                <?php endif; ?>
                <?php if (!can($item['perm'])) continue; ?>
                <li>
                    <a href="<?= e(baseUrl($item['url'])) ?>"
                       class="sidebar-link <?= $active === $item['key'] ? 'active' : '' ?>">
                        <i class="bi <?= e($item['icon']) ?>"></i><span><?= e($item['label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <div class="sidebar-footer px-3 py-3 mt-auto small text-muted">
        <?= e(APP_NAME) ?> v<?= e(APP_VERSION) ?>
    </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
