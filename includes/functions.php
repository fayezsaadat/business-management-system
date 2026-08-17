<?php
/**
 * Core helper functions: escaping, CSRF, settings, money, logging,
 * notifications, stock movements and permission checks.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/* ------------------------------------------------------------------ */
/* Output / escaping                                                   */
/* ------------------------------------------------------------------ */
function e(?string $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : baseUrl($path)));
    exit;
}

/* ------------------------------------------------------------------ */
/* Flash messages                                                      */
/* ------------------------------------------------------------------ */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function getFlashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ------------------------------------------------------------------ */
/* CSRF protection                                                     */
/* ------------------------------------------------------------------ */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="_token" value="' . csrfToken() . '">';
}

function verifyCsrf(): void
{
    $token = $_POST['_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('Invalid CSRF token. Reload the page and try again.');
    }
}

/* ------------------------------------------------------------------ */
/* Settings (cached per request)                                       */
/* ------------------------------------------------------------------ */
function settingsAll(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db()->query('SELECT setting_key, setting_value FROM settings') as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
        date_default_timezone_set($cache['timezone'] ?? 'UTC');
    }
    return $cache;
}

function setting(string $key, ?string $default = ''): string
{
    $all = settingsAll();
    return array_key_exists($key, $all) ? (string)$all[$key] : (string)$default;
}

function company(): array
{
    static $company = null;
    if ($company === null) {
        $company = db()->query('SELECT * FROM companies ORDER BY id LIMIT 1')->fetch() ?: [];
    }
    return $company;
}

/* ------------------------------------------------------------------ */
/* Formatting                                                          */
/* ------------------------------------------------------------------ */
function money($amount): string
{
    $sym = setting('currency_symbol', '$');
    return $sym . number_format((float)$amount, 2);
}

function fqty($qty): string
{
    return rtrim(rtrim(number_format((float)$qty, 2, '.', ''), '0'), '.');
}

function fdate(?string $date): string
{
    if (!$date) return '-';
    $ts = strtotime($date);
    return $ts ? date(setting('date_format', 'Y-m-d'), $ts) : '-';
}

function statusBadge(string $status): string
{
    $map = [
        'paid' => 'success', 'pending' => 'warning', 'partial' => 'info',
        'cancelled' => 'danger', 'active' => 'success', 'inactive' => 'secondary',
        'on_leave' => 'warning', 'terminated' => 'danger',
    ];
    $class = $map[$status] ?? 'secondary';
    return '<span class="badge text-bg-' . $class . '">' . e(ucfirst(str_replace('_', ' ', $status))) . '</span>';
}

/* ------------------------------------------------------------------ */
/* Activity log & notifications                                        */
/* ------------------------------------------------------------------ */
function logActivity(string $action, ?string $details = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) VALUES (?,?,?,?,?)'
    );
    $stmt->execute([
        $_SESSION['user_id'] ?? null,
        $action,
        $details,
        $_SERVER['REMOTE_ADDR'] ?? null,
        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250),
    ]);
}

function notify(?int $userId, string $type, string $title, ?string $message = null, ?string $link = null): void
{
    db()->prepare('INSERT INTO notifications (user_id, type, title, message, link) VALUES (?,?,?,?,?)')
        ->execute([$userId, $type, $title, $message, $link]);
}

/** Notify all users that currently hold a given permission. */
function notifyPermission(string $permission, string $type, string $title, string $message, ?string $link = null): void
{
    $stmt = db()->prepare(
        'SELECT DISTINCT u.id FROM users u
         JOIN role_permissions rp ON rp.role_id = u.role_id
         JOIN permissions p ON p.id = rp.permission_id
         WHERE p.slug = ? AND u.status = "active"'
    );
    $stmt->execute([$permission]);
    foreach ($stmt->fetchAll() as $u) {
        notify((int)$u['id'], $type, $title, $message, $link);
    }
}

/* ------------------------------------------------------------------ */
/* Inventory helpers                                                   */
/* ------------------------------------------------------------------ */
/**
 * Move stock for a product. $qty > 0 adds, $qty < 0 removes.
 * Keeps products.quantity and inventory.quantity in sync, logs the
 * movement and raises a low-stock notification when needed.
 * MUST be called inside a transaction when part of a larger write.
 */
function stockMove(int $productId, float $qty, string $refType, ?int $refId, ?float $unitCost = null, ?string $note = null): void
{
    $pdo = db();
    $type = $qty >= 0 ? 'in' : 'out';

    $pdo->prepare('INSERT INTO inventory (product_id, quantity) VALUES (?,0)
                   ON DUPLICATE KEY UPDATE product_id = product_id')->execute([$productId]);

    $pdo->prepare('UPDATE products SET quantity = quantity + ? WHERE id = ?')->execute([$qty, $productId]);
    $pdo->prepare('UPDATE inventory SET quantity = quantity + ? WHERE product_id = ?')->execute([$qty, $productId]);

    $newQty = (float)$pdo->query('SELECT quantity FROM products WHERE id = ' . (int)$productId)->fetchColumn();

    $pdo->prepare(
        'INSERT INTO inventory_transactions (product_id, type, quantity, balance_after, reference_type, reference_id, unit_cost, note, user_id)
         VALUES (?,?,?,?,?,?,?,?,?)'
    )->execute([$productId, $type, abs($qty), $newQty, $refType, $refId, $unitCost, $note, $_SESSION['user_id'] ?? null]);

    checkLowStock($productId);
}

/** Absolute stock correction (physical count). */
function stockSet(int $productId, float $newQty, ?string $note = null): void
{
    $pdo = db();
    $pdo->prepare('INSERT INTO inventory (product_id, quantity) VALUES (?,0)
                   ON DUPLICATE KEY UPDATE product_id = product_id')->execute([$productId]);
    $pdo->prepare('UPDATE products SET quantity = ? WHERE id = ?')->execute([$newQty, $productId]);
    $pdo->prepare('UPDATE inventory SET quantity = ? WHERE product_id = ?')->execute([$newQty, $productId]);
    $pdo->prepare(
        'INSERT INTO inventory_transactions (product_id, type, quantity, balance_after, reference_type, note, user_id)
         VALUES (?,?,?,?,?,?,?)'
    )->execute([$productId, 'adjustment', $newQty, $newQty, 'adjustment', $note, $_SESSION['user_id'] ?? null]);
    checkLowStock($productId);
}

function checkLowStock(int $productId): void
{
    if (setting('low_stock_alerts', '1') !== '1') return;
    $p = db()->prepare('SELECT name, quantity, min_stock FROM products WHERE id = ?');
    $p->execute([$productId]);
    $prod = $p->fetch();
    if (!$prod) return;

    if ((float)$prod['quantity'] <= (float)$prod['min_stock']) {
        // avoid duplicating an unread alert for the same product
        $link = 'products/view.php?id=' . $productId;
        $exists = db()->prepare('SELECT COUNT(*) FROM notifications WHERE is_read = 0 AND link = ?');
        $exists->execute([$link]);
        if ((int)$exists->fetchColumn() === 0) {
            $state = (float)$prod['quantity'] <= 0 ? 'out of stock' : 'low on stock';
            notifyPermission('inventory.view', 'warning', 'Stock alert: ' . $prod['name'],
                sprintf('%s is %s (remaining: %s, minimum: %s).', $prod['name'], $state, fqty($prod['quantity']), fqty($prod['min_stock'])),
                $link);
        }
    }
}

/* ------------------------------------------------------------------ */
/* Invoice / purchase payment reconciliation                           */
/* ------------------------------------------------------------------ */
function recalcInvoice(int $invoiceId): void
{
    $pdo = db();
    $inv = $pdo->prepare('SELECT sale_id, total FROM invoices WHERE id = ?');
    $inv->execute([$invoiceId]);
    $row = $inv->fetch();
    if (!$row) return;

    $paid = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM payments WHERE invoice_id = ?');
    $paid->execute([$invoiceId]);
    $paidSum = (float)$paid->fetchColumn();
    $total = (float)$row['total'];
    $due   = max(0, $total - $paidSum);

    $status = 'pending';
    if ($due <= 0.00001) $status = 'paid';
    elseif ($paidSum > 0) $status = 'partial';

    $pdo->prepare('UPDATE invoices SET paid = ?, due = ?, status = ? WHERE id = ? AND status <> "cancelled"')
        ->execute([$paidSum, $due, $status, $invoiceId]);
}

function recalcPurchase(int $purchaseId): void
{
    $pdo = db();
    $pur = $pdo->prepare('SELECT total FROM purchases WHERE id = ?');
    $pur->execute([$purchaseId]);
    $row = $pur->fetch();
    if (!$row) return;

    $paid = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM payments WHERE purchase_id = ?');
    $paid->execute([$purchaseId]);
    $paidSum = (float)$paid->fetchColumn();
    $total = (float)$row['total'];
    $due   = max(0, $total - $paidSum);

    $status = 'pending';
    if ($due <= 0.00001) $status = 'paid';
    elseif ($paidSum > 0) $status = 'partial';

    $pdo->prepare('UPDATE purchases SET paid = ?, due = ?, status = ? WHERE id = ? AND status <> "cancelled"')
        ->execute([$paidSum, $due, $status, $purchaseId]);
}

/* ------------------------------------------------------------------ */
/* Permissions                                                         */
/* ------------------------------------------------------------------ */
function currentUser(): ?array
{
    static $user = false;
    if ($user === false) {
        if (empty($_SESSION['user_id'])) { $user = null; return null; }
        $stmt = db()->prepare(
            'SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?'
        );
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

function loadPermissions(int $roleId): array
{
    $stmt = db()->prepare(
        'SELECT p.slug FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ?'
    );
    $stmt->execute([$roleId]);
    return array_column($stmt->fetchAll(), 'slug');
}

function can(string $permission): bool
{
    $perms = $_SESSION['permissions'] ?? [];
    return in_array($permission, $perms, true) || (($_SESSION['role_name'] ?? '') === 'Super Admin');
}

function requirePermission(string $permission): void
{
    if (!can($permission)) {
        logActivity('access.denied', 'Missing permission: ' . $permission . ' @ ' . ($_SERVER['REQUEST_URI'] ?? ''));
        http_response_code(403);
        exit('<h1 style="font-family:sans-serif;padding:40px">403 — You do not have permission to access this page.</h1>');
    }
}

/* ------------------------------------------------------------------ */
/* Document numbers / codes                                            */
/* ------------------------------------------------------------------ */
/**
 * Build a document number from the freshly inserted row id.
 * Pattern: insert row with a temp unique value, then UPDATE to
 * docNo(prefix, $id) inside the same transaction — race-free.
 */
function docNo(string $prefix, int $id): string
{
    return $prefix . str_pad((string)$id, 5, '0', STR_PAD_LEFT);
}

function nextCode(string $table, string $prefix, int $pad = 4): string
{
    if (!in_array($table, ['customers', 'suppliers', 'employees'], true)) throw new InvalidArgumentException('bad table');
    $max = (int)db()->query("SELECT COALESCE(MAX(id),0) FROM `$table`")->fetchColumn();
    return $prefix . str_pad((string)($max + 1), $pad, '0', STR_PAD_LEFT);
}

/* ------------------------------------------------------------------ */
/* Pagination                                                          */
/* ------------------------------------------------------------------ */
function paginate(int $total, int $page, int $perPage, string $qs): string
{
    $pages = max(1, (int)ceil($total / $perPage));
    if ($pages <= 1) return '';
    $html = '<nav><ul class="pagination pagination-sm mb-0 justify-content-end">';
    for ($i = 1; $i <= $pages; $i++) {
        $active = $i === $page ? ' active' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="?page=' . $i . $qs . '">' . $i . '</a></li>';
    }
    return $html . '</ul></nav>';
}

/* ------------------------------------------------------------------ */
/* CSV export                                                          */
/* ------------------------------------------------------------------ */
function exportCsv(string $filename, array $headers, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM for Excel
    fputcsv($out, $headers, escape: '');
    foreach ($rows as $row) fputcsv($out, $row, escape: '');
    fclose($out);
    exit;
}

/* ------------------------------------------------------------------ */
/* Uploads                                                             */
/* ------------------------------------------------------------------ */
function handleImageUpload(string $field, ?string $oldFile = null): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return $oldFile;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed.');
    if ($f['size'] > 2 * 1024 * 1024) throw new RuntimeException('Image must be under 2MB.');
    $mime = mime_content_type($f['tmp_name']);
    $ext  = match ($mime) {
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif',
        default => throw new RuntimeException('Only JPG, PNG, WEBP or GIF images are allowed.'),
    };
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0775, true);
    $name = uniqid('img_', true) . '.' . $ext;
    move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name);
    if ($oldFile && is_file(UPLOAD_DIR . $oldFile)) @unlink(UPLOAD_DIR . $oldFile);
    return $name;
}

/* ------------------------------------------------------------------ */
/* Simple i18n                                                         */
/* ------------------------------------------------------------------ */
function t(string $key): string
{
    static $lang = null;
    if ($lang === null) {
        $lang = require __DIR__ . '/lang.php';
    }
    $l = setting('language', 'en');
    return $lang[$l][$key] ?? $lang['en'][$key] ?? $key;
}

/** Server-side input helpers */
function post(string $key, $default = null)
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function postFloat(string $key, float $default = 0.0): float
{
    return is_numeric($_POST[$key] ?? null) ? (float)$_POST[$key] : $default;
}

function postInt(string $key, int $default = 0): int
{
    return is_numeric($_POST[$key] ?? null) ? (int)$_POST[$key] : $default;
}

function validDate(?string $d): bool
{
    return is_string($d) && (bool)strtotime($d);
}
