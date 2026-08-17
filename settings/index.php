<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('settings.manage');

$pageTitle  = t('settings');
$activeMenu = 'settings';
$company    = company();
$tab        = $_GET['tab'] ?? 'company';

$currencies = ['USD' => 'US Dollar ($)', 'EUR' => 'Euro (€)', 'GBP' => 'British Pound (£)', 'AFN' => 'Afghan Afghani (؋)',
               'PKR' => 'Pakistani Rupee (₨)', 'INR' => 'Indian Rupee (₹)', 'IRR' => 'Iranian Rial (﷼)', 'TRY' => 'Turkish Lira (₺)',
               'AED' => 'UAE Dirham (د.إ)', 'SAR' => 'Saudi Riyal (﷼)'];
$timezones  = ['Asia/Kabul' => 'Kabul (GMT+4:30)', 'Asia/Tehran' => 'Tehran', 'Asia/Dubai' => 'Dubai', 'UTC' => 'UTC',
               'Europe/London' => 'London', 'Europe/Berlin' => 'Berlin', 'America/New_York' => 'New York'];

include __DIR__ . '/../includes/header.php';
?>
<ul class="nav nav-tabs mb-4">
    <li class="nav-item"><a class="nav-link <?= $tab === 'company' ? 'active' : '' ?>" href="?tab=company"><i class="bi bi-building me-1"></i>Company</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'financial' ? 'active' : '' ?>" href="?tab=financial"><i class="bi bi-currency-dollar me-1"></i>Currency &amp; Tax</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'invoice' ? 'active' : '' ?>" href="?tab=invoice"><i class="bi bi-receipt me-1"></i>Invoice</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'system' ? 'active' : '' ?>" href="?tab=system"><i class="bi bi-sliders me-1"></i>System</a></li>
</ul>

<?php if ($tab === 'company'): ?>
<div class="card">
    <div class="card-header">Company profile</div>
    <div class="card-body">
        <form method="post" action="save.php" enctype="multipart/form-data">
            <?= csrfField() ?>
            <input type="hidden" name="section" value="company">
            <div class="row g-3">
                <div class="col-md-8">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label required">Company name</label><input class="form-control" name="name" value="<?= e($company['name'] ?? '') ?>" required></div>
                        <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($company['email'] ?? '') ?>"></div>
                        <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($company['phone'] ?? '') ?>"></div>
                        <div class="col-md-6"><label class="form-label">Website</label><input class="form-control" name="website" value="<?= e($company['website'] ?? '') ?>"></div>
                        <div class="col-12"><label class="form-label">Address</label><input class="form-control" name="address" value="<?= e($company['address'] ?? '') ?>"></div>
                        <div class="col-md-6"><label class="form-label">Tax number / TIN</label><input class="form-control" name="tax_number" value="<?= e($company['tax_number'] ?? '') ?>"></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Logo</label>
                    <div class="border rounded p-3 text-center mb-2 bg-body-tertiary">
                        <?php if (!empty($company['logo'])): ?>
                            <img src="<?= e(baseUrl(UPLOAD_URL . $company['logo'])) ?>" style="max-height:90px;max-width:100%" alt="logo">
                        <?php else: ?>
                            <i class="bi bi-image fs-1 text-muted"></i>
                        <?php endif; ?>
                    </div>
                    <input class="form-control" type="file" name="logo" accept="image/*">
                    <div class="form-text">Shown on the sidebar and printed invoices. Max 2MB.</div>
                </div>
            </div>
            <button class="btn btn-primary mt-4"><i class="bi bi-check2 me-1"></i><?= e(t('save')) ?></button>
        </form>
    </div>
</div>

<?php elseif ($tab === 'financial'): ?>
<div class="card">
    <div class="card-header">Currency &amp; tax</div>
    <div class="card-body">
        <form method="post" action="save.php">
            <?= csrfField() ?>
            <input type="hidden" name="section" value="financial">
            <div class="row g-3" style="max-width:640px">
                <div class="col-md-6">
                    <label class="form-label">Currency</label>
                    <select class="form-select" name="currency">
                        <?php foreach ($currencies as $code => $lbl): ?>
                            <option value="<?= e($code) ?>" <?= setting('currency', 'USD') === $code ? 'selected' : '' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Currency symbol</label>
                    <input class="form-control" name="currency_symbol" value="<?= e(setting('currency_symbol', '$')) ?>" maxlength="5">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Default tax rate % <span class="text-muted small">(new products)</span></label>
                    <input class="form-control" type="number" step="0.01" min="0" max="100" name="default_tax_rate" value="<?= e(setting('default_tax_rate', '0')) ?>">
                </div>
            </div>
            <button class="btn btn-primary mt-4"><i class="bi bi-check2 me-1"></i><?= e(t('save')) ?></button>
        </form>
    </div>
</div>

<?php elseif ($tab === 'invoice'): ?>
<div class="card">
    <div class="card-header">Invoice settings</div>
    <div class="card-body">
        <form method="post" action="save.php">
            <?= csrfField() ?>
            <input type="hidden" name="section" value="invoice">
            <div class="row g-3" style="max-width:760px">
                <div class="col-md-4"><label class="form-label">Invoice prefix</label><input class="form-control" name="invoice_prefix" value="<?= e(setting('invoice_prefix', 'INV-')) ?>"></div>
                <div class="col-md-4"><label class="form-label">Sale prefix</label><input class="form-control" name="sale_prefix" value="<?= e(setting('sale_prefix', 'SAL-')) ?>"></div>
                <div class="col-md-4"><label class="form-label">Purchase prefix</label><input class="form-control" name="purchase_prefix" value="<?= e(setting('purchase_prefix', 'PUR-')) ?>"></div>
                <div class="col-12"><label class="form-label">Default invoice notes</label><textarea class="form-control" name="invoice_notes" rows="2"><?= e($company['invoice_notes'] ?? '') ?></textarea></div>
                <div class="col-12"><label class="form-label">Invoice terms</label><textarea class="form-control" name="invoice_terms" rows="3"><?= e($company['invoice_terms'] ?? '') ?></textarea></div>
            </div>
            <button class="btn btn-primary mt-4"><i class="bi bi-check2 me-1"></i><?= e(t('save')) ?></button>
        </form>
    </div>
</div>

<?php else: ?>
<div class="card">
    <div class="card-header">System preferences</div>
    <div class="card-body">
        <form method="post" action="save.php">
            <?= csrfField() ?>
            <input type="hidden" name="section" value="system">
            <div class="row g-3" style="max-width:640px">
                <div class="col-md-6">
                    <label class="form-label">Language / زبان</label>
                    <select class="form-select" name="language">
                        <option value="en" <?= setting('language', 'en') === 'en' ? 'selected' : '' ?>>English</option>
                        <option value="fa" <?= setting('language') === 'fa' ? 'selected' : '' ?>>دری (Dari)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Default theme</label>
                    <select class="form-select" name="theme">
                        <option value="light" <?= setting('theme', 'light') === 'light' ? 'selected' : '' ?>>Light</option>
                        <option value="dark" <?= setting('theme') === 'dark' ? 'selected' : '' ?>>Dark</option>
                    </select>
                    <div class="form-text">Users can still toggle dark/light anytime.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Timezone</label>
                    <select class="form-select" name="timezone">
                        <?php foreach ($timezones as $tz => $lbl): ?>
                            <option value="<?= e($tz) ?>" <?= setting('timezone', 'UTC') === $tz ? 'selected' : '' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Date format</label>
                    <select class="form-select" name="date_format">
                        <?php foreach (['Y-m-d', 'd/m/Y', 'm/d/Y', 'd M Y'] as $f): ?>
                            <option value="<?= e($f) ?>" <?= setting('date_format', 'Y-m-d') === $f ? 'selected' : '' ?>><?= e($f . '  (' . date($f) . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Rows per page</label>
                    <input class="form-control" type="number" min="5" max="100" name="items_per_page" value="<?= e(setting('items_per_page', '15')) ?>">
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="low_stock_alerts" value="1" id="lsw" <?= setting('low_stock_alerts', '1') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="lsw">Enable low-stock notifications</label>
                    </div>
                </div>
            </div>
            <button class="btn btn-primary mt-4"><i class="bi bi-check2 me-1"></i><?= e(t('save')) ?></button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
