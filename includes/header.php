<?php
/**
 * Page header: <head>, top navbar, opens layout. Expects $pageTitle and optional $activeMenu.
 */
$company  = company();
$user     = currentUser();
$appTheme = setting('theme', 'light');
$logoUrl  = !empty($company['logo']) ? baseUrl(UPLOAD_URL . $company['logo']) : null;
?>
<!DOCTYPE html>
<html lang="<?= e(setting('language', 'en')) ?>" dir="<?= setting('language', 'en') === 'fa' ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($pageTitle ?? 'Dashboard') . ' — ' . ($company['name'] ?? APP_NAME)) ?></title>
<link rel="icon" type="image/png" href="<?= e(baseUrl('assets/img/favicon.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(baseUrl('assets/img/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(baseUrl('assets/css/style.css')) ?>?v=2" rel="stylesheet">
<script>
/* Apply theme early to avoid flash */
(function(){var s=localStorage.getItem('bms-theme')||'<?= e($appTheme) ?>';
document.documentElement.setAttribute('data-bs-theme',s);})();
</script>
</head>
<body>
<div class="app-wrapper">

    <!-- ===================== SIDEBAR ===================== -->
    <?php require __DIR__ . '/sidebar.php'; ?>

    <!-- ===================== MAIN ===================== -->
    <div class="app-main">
        <nav class="navbar topbar px-3 px-lg-4 sticky-top">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggle" aria-label="Menu">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="h5 mb-0 fw-semibold d-none d-sm-block"><?= e($pageTitle ?? '') ?></h1>
            </div>

            <form class="d-none d-md-flex global-search" role="search" method="get" action="<?= e(baseUrl('search.php')) ?>">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input class="form-control" type="search" name="q" placeholder="<?= e(t('search')) ?> — customers, products, invoices…"
                           value="<?= e($_GET['q'] ?? '') ?>" aria-label="Search">
                </div>
            </form>

            <div class="d-flex align-items-center gap-1 gap-md-2">
                <button class="btn btn-sm btn-icon" id="themeToggle" title="Toggle dark / light">
                    <i class="bi bi-moon-stars"></i>
                </button>

                <!-- Notifications -->
                <div class="dropdown">
                    <button class="btn btn-sm btn-icon position-relative" data-bs-toggle="dropdown" id="notifBell" aria-expanded="false">
                        <i class="bi bi-bell"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" id="notifCount">0</span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end notification-menu shadow" id="notifMenu">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <strong><?= e(t('notifications')) ?></strong>
                            <button class="btn btn-link btn-sm p-0" id="notifReadAll">Mark all read</button>
                        </div>
                        <div id="notifList"><div class="px-3 py-3 text-muted small">Loading…</div></div>
                        <div class="border-top text-center py-1">
                            <a href="<?= e(baseUrl('notifications.php')) ?>" class="small text-decoration-none">View all</a>
                        </div>
                    </div>
                </div>

                <!-- User menu -->
                <div class="dropdown">
                    <button class="btn btn-sm d-flex align-items-center gap-2 user-chip" data-bs-toggle="dropdown">
                        <span class="avatar"><?= e(strtoupper(substr($user['name'] ?? 'U', 0, 1))) ?></span>
                        <span class="d-none d-md-block text-start">
                            <span class="d-block fw-semibold small lh-1"><?= e($user['name'] ?? '') ?></span>
                            <span class="d-block text-muted" style="font-size:.72rem"><?= e($user['role_name'] ?? '') ?></span>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><a class="dropdown-item" href="<?= e(baseUrl('profile.php')) ?>"><i class="bi bi-person me-2"></i><?= e(t('profile')) ?></a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?= e(baseUrl('logout.php')) ?>"><i class="bi bi-box-arrow-right me-2"></i><?= e(t('logout')) ?></a></li>
                    </ul>
                </div>
            </div>
        </nav>

        <main class="app-content px-3 px-lg-4 py-4">
            <?php foreach (getFlashes() as $msg): ?>
                <div class="alert alert-<?= e($msg['type']) ?> alert-dismissible fade show" role="alert">
                    <?= e($msg['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endforeach; ?>
