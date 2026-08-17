<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('settings.manage');
verifyCsrf();

$pdo     = db();
$section = (string)post('section');

function saveSetting(string $key, string $value): void
{
    db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?,?)
                   ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)')
        ->execute([$key, $value]);
}

try {
    if ($section === 'company') {
        $name = (string)post('name');
        if ($name === '') throw new RuntimeException('Company name is required.');
        $logo = handleImageUpload('logo', company()['logo'] ?? null);
        $pdo->prepare('UPDATE companies SET name=?, email=?, phone=?, address=?, website=?, tax_number=?, logo=? WHERE id=1')
            ->execute([
                $name,
                filter_var(post('email'), FILTER_VALIDATE_EMAIL) ? post('email') : null,
                (string)post('phone'), (string)post('address'), (string)post('website'),
                (string)post('tax_number'), $logo,
            ]);
        logActivity('settings.update', 'Updated company profile');
        flash('success', 'Company profile saved.');
        redirect('settings/index.php?tab=company');
    }

    if ($section === 'financial') {
        saveSetting('currency', preg_replace('/[^A-Z]/', '', strtoupper((string)post('currency', 'USD'))) ?: 'USD');
        $sym = (string)post('currency_symbol', '$');
        saveSetting('currency_symbol', function_exists('mb_substr') ? mb_substr($sym, 0, 5) : substr($sym, 0, 5));
        saveSetting('default_tax_rate', (string)max(0, min(100, postFloat('default_tax_rate'))));
        logActivity('settings.update', 'Updated currency & tax settings');
        flash('success', 'Currency & tax settings saved.');
        redirect('settings/index.php?tab=financial');
    }

    if ($section === 'invoice') {
        saveSetting('invoice_prefix', (string)post('invoice_prefix', 'INV-'));
        saveSetting('sale_prefix', (string)post('sale_prefix', 'SAL-'));
        saveSetting('purchase_prefix', (string)post('purchase_prefix', 'PUR-'));
        $pdo->prepare('UPDATE companies SET invoice_notes=?, invoice_terms=? WHERE id=1')
            ->execute([(string)post('invoice_notes'), (string)post('invoice_terms')]);
        logActivity('settings.update', 'Updated invoice settings');
        flash('success', 'Invoice settings saved.');
        redirect('settings/index.php?tab=invoice');
    }

    if ($section === 'system') {
        saveSetting('language', in_array(post('language'), ['en', 'fa'], true) ? post('language') : 'en');
        saveSetting('theme', post('theme') === 'dark' ? 'dark' : 'light');
        saveSetting('timezone', (string)post('timezone', 'UTC'));
        saveSetting('date_format', (string)post('date_format', 'Y-m-d'));
        saveSetting('items_per_page', (string)max(5, min(100, postInt('items_per_page', 15))));
        saveSetting('low_stock_alerts', isset($_POST['low_stock_alerts']) ? '1' : '0');
        logActivity('settings.update', 'Updated system preferences');
        flash('success', 'System preferences saved.');
        redirect('settings/index.php?tab=system');
    }

    throw new RuntimeException('Unknown settings section.');
} catch (RuntimeException $ex) {
    flash('danger', $ex->getMessage());
    redirect('settings/index.php');
}
