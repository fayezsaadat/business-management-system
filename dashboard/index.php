<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('dashboard.view');

$pageTitle  = t('dashboard');
$activeMenu = 'dashboard';
$pdo = db();

$monthStart = date('Y-m-01');
$sym = setting('currency_symbol', '$');

/* ---- KPI cards ---- */
$totalSales = (float)$pdo->query(
    "SELECT COALESCE(SUM(s.total),0) FROM sales s JOIN invoices i ON i.sale_id = s.id WHERE i.status <> 'cancelled'"
)->fetchColumn();
$monthSales = (float)$pdo->query(
    "SELECT COALESCE(SUM(s.total),0) FROM sales s JOIN invoices i ON i.sale_id = s.id
     WHERE i.status <> 'cancelled' AND s.sale_date >= '$monthStart'"
)->fetchColumn();

$totalPurchases = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM purchases WHERE status <> 'cancelled'")->fetchColumn();
$monthPurchases = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM purchases WHERE status <> 'cancelled' AND purchase_date >= '$monthStart'")->fetchColumn();

$totalExpenses = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses")->fetchColumn();
$monthExpenses = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date >= '$monthStart'")->fetchColumn();

$totalIncome = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE type = 'in'")->fetchColumn();
$monthIncome = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE type = 'in' AND payment_date >= '$monthStart'")->fetchColumn();

$grossProfit = (float)$pdo->query(
    "SELECT COALESCE(SUM(si.unit_price * si.quantity - si.discount_amount - si.cost_price * si.quantity),0)
     FROM sale_items si JOIN sales s ON s.id = si.sale_id JOIN invoices i ON i.sale_id = s.id
     WHERE i.status <> 'cancelled'"
)->fetchColumn();
$netProfit      = $grossProfit - $totalExpenses;
$monthGross     = (float)$pdo->query(
    "SELECT COALESCE(SUM(si.unit_price * si.quantity - si.discount_amount - si.cost_price * si.quantity),0)
     FROM sale_items si JOIN sales s ON s.id = si.sale_id JOIN invoices i ON i.sale_id = s.id
     WHERE i.status <> 'cancelled' AND s.sale_date >= '$monthStart'"
)->fetchColumn();
$monthNet = $monthGross - $monthExpenses;

$customerCount = (int)$pdo->query("SELECT COUNT(*) FROM customers WHERE status='active'")->fetchColumn();
$supplierCount = (int)$pdo->query("SELECT COUNT(*) FROM suppliers WHERE status='active'")->fetchColumn();
$productCount  = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='active'")->fetchColumn();

$pending = $pdo->query("SELECT COUNT(*) c, COALESCE(SUM(due),0) d FROM invoices WHERE status IN ('pending','partial')")->fetch();

$lowStock = $pdo->query(
    "SELECT id, name, sku, quantity, min_stock FROM products WHERE status='active' AND quantity <= min_stock ORDER BY quantity ASC LIMIT 8"
)->fetchAll();

$recentInvoices = $pdo->query(
    "SELECT i.id, i.invoice_no, i.issue_date, i.total, i.status, COALESCE(c.name,'Walk-in') AS customer
     FROM invoices i LEFT JOIN customers c ON c.id = i.customer_id
     ORDER BY i.id DESC LIMIT 7"
)->fetchAll();

$cards = [
    ['label' => 'Total Sales',     'icon' => 'bi-cart3',          'cls' => 'g-indigo', 'n' => $totalSales,     'sub' => 'This month: ' . money($monthSales),   'money' => true,  'link' => 'sales/index.php'],
    ['label' => 'Net Profit',      'icon' => 'bi-graph-up-arrow', 'cls' => 'g-emerald','n' => $netProfit,      'sub' => 'This month: ' . money($monthNet),      'money' => true,  'link' => 'reports/index.php?report=profit_loss'],
    ['label' => 'Total Income',    'icon' => 'bi-cash-coin',      'cls' => 'g-teal',   'n' => $totalIncome,    'sub' => 'This month: ' . money($monthIncome),   'money' => true,  'link' => 'payments/index.php'],
    ['label' => 'Pending Invoices','icon' => 'bi-hourglass-split','cls' => 'g-amber',  'n' => (float)$pending['d'], 'sub' => (int)$pending['c'] . ' open invoices', 'money' => true, 'link' => 'invoices/index.php'],
    ['label' => 'Total Purchases', 'icon' => 'bi-bag',            'cls' => 'g-rose',   'n' => $totalPurchases, 'sub' => 'This month: ' . money($monthPurchases),'money' => true,  'link' => 'purchases/index.php'],
    ['label' => 'Total Expenses',  'icon' => 'bi-wallet2',        'cls' => 'g-violet', 'n' => $totalExpenses,  'sub' => 'This month: ' . money($monthExpenses), 'money' => true,  'link' => 'expenses/index.php'],
    ['label' => 'Customers',       'icon' => 'bi-people',         'cls' => 'g-cyan',   'n' => $customerCount,  'sub' => $supplierCount . ' active suppliers',   'money' => false, 'link' => 'customers/index.php'],
    ['label' => 'Products',        'icon' => 'bi-box-seam',       'cls' => 'g-slate',  'n' => $productCount,   'sub' => count($lowStock) . ' items low on stock','money' => false, 'link' => 'products/index.php'],
];

$hour = (int)date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

include __DIR__ . '/../includes/header.php';
?>

<!-- ============ HERO ============ -->
<div class="hero mb-4 reveal">
    <svg class="hero-deco" width="260" height="170" viewBox="0 0 260 170" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect x="20" y="104" width="34" height="56" rx="7" fill="#fff"/>
        <rect x="70" y="76" width="34" height="84" rx="7" fill="#fff"/>
        <rect x="120" y="98" width="34" height="62" rx="7" fill="#fff"/>
        <rect x="170" y="48" width="34" height="112" rx="7" fill="#fff"/>
        <rect x="220" y="20" width="34" height="140" rx="7" fill="#fff"/>
        <path d="M37 90 L87 62 L137 86 L187 34 L237 8" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
    <div class="hero-body">
        <div>
            <div class="hero-kicker"><?= e(date('l, d F Y')) ?></div>
            <h2 class="mb-1"><?= e($greeting) ?>, <?= e(explode(' ', currentUser()['name'] ?? 'there')[0]) ?> </h2>
            <p class="mb-0 opacity-75">Here is what's happening at <?= e($company['name'] ?? APP_NAME) ?> today.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if (can('sales.create')): ?>
            <a class="btn btn-solid" href="<?= e(baseUrl('sales/create.php')) ?>"><i class="bi bi-plus-lg me-1"></i>New Sale</a>
            <?php endif; ?>
            <?php if (can('purchases.create')): ?>
            <a class="btn btn-ghost" href="<?= e(baseUrl('purchases/create.php')) ?>"><i class="bi bi-bag-plus me-1"></i>New Purchase</a>
            <?php endif; ?>
            <?php if (can('reports.view')): ?>
            <a class="btn btn-ghost" href="<?= e(baseUrl('reports/index.php')) ?>"><i class="bi bi-graph-up me-1"></i>Reports</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ============ KPI CARDS ============ -->
<div class="row g-3 mb-4">
    <?php foreach ($cards as $i => $c): ?>
    <div class="col-6 col-md-4 col-xl-3 reveal reveal-<?= ($i % 4) + 1 ?>">
        <a href="<?= e(baseUrl($c['link'])) ?>" class="text-decoration-none" style="color:inherit">
        <div class="card h-100 <?= e($c['cls']) ?>">
            <div class="card-body stat-card">
                <span class="stat-icon"><i class="bi <?= e($c['icon']) ?>"></i></span>
                <div class="min-w-0">
                    <div class="stat-value">
                        <span class="count-up" data-target="<?= e((string)$c['n']) ?>"
                              data-format="<?= $c['money'] ? 'money' : 'int' ?>"
                              data-symbol="<?= e($c['money'] ? $sym : '') ?>">0</span>
                    </div>
                    <div class="stat-label"><?= e($c['label']) ?></div>
                    <div class="stat-sub"><?= e($c['sub']) ?></div>
                </div>
            </div>
        </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<!-- ============ CHARTS ============ -->
<div class="row g-4 mb-4">
    <div class="col-lg-8" data-reveal>
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bar-chart-line text-primary me-1"></i>Sales &amp; Profit — last 12 months</span>
                <a class="btn btn-sm btn-outline-primary" href="<?= e(baseUrl('reports/index.php?report=sales')) ?>">Full report</a>
            </div>
            <div class="card-body"><div class="chart-container"><canvas id="salesChart"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-4" data-reveal>
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-pie-chart text-primary me-1"></i>Expenses by category</div>
            <div class="card-body"><div class="chart-container"><canvas id="expenseChart"></canvas></div></div>
        </div>
    </div>
</div>

<!-- ============ LISTS ============ -->
<div class="row g-4">
    <div class="col-lg-8" data-reveal>
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history text-primary me-1"></i>Recent transactions</span>
                <a class="btn btn-sm btn-outline-primary" href="<?= e(baseUrl('invoices/index.php')) ?>">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Invoice</th><th>Customer</th><th>Date</th><th class="text-end">Total</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentInvoices as $inv): ?>
                        <tr>
                            <td><a href="<?= e(baseUrl('invoices/view.php?id=' . $inv['id'])) ?>" class="fw-semibold text-decoration-none"><?= e($inv['invoice_no']) ?></a></td>
                            <td><?= e($inv['customer']) ?></td>
                            <td class="text-muted"><?= e(fdate($inv['issue_date'])) ?></td>
                            <td class="text-end fw-bold"><?= e(money($inv['total'])) ?></td>
                            <td><?= statusBadge($inv['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recentInvoices): ?><tr><td colspan="5" class="text-center text-muted py-4">No transactions yet — create your first sale!</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4" data-reveal>
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-exclamation-triangle text-warning me-1"></i>Low-stock alerts</span>
                <a class="btn btn-sm btn-outline-primary" href="<?= e(baseUrl('inventory/index.php?filter=low')) ?>">Inventory</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <tbody>
                    <?php foreach ($lowStock as $p): ?>
                        <tr>
                            <td>
                                <a href="<?= e(baseUrl('products/view.php?id=' . $p['id'])) ?>" class="fw-semibold text-decoration-none"><?= e($p['name']) ?></a>
                                <div class="text-muted small"><?= e($p['sku']) ?></div>
                            </td>
                            <td class="text-end">
                                <span class="badge text-bg-<?= (float)$p['quantity'] <= 0 ? 'danger' : 'warning' ?>">
                                    <?= (float)$p['quantity'] <= 0 ? 'Out of stock' : e(fqty($p['quantity'])) . ' left' ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <?php if (can('purchases.create')): ?>
                                <a class="btn btn-sm btn-outline-success" href="<?= e(baseUrl('purchases/create.php?product=' . $p['id'])) ?>" title="Reorder"><i class="bi bi-bag-plus"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$lowStock): ?>
                        <tr><td class="text-center py-5">
                            <i class="bi bi-check-circle text-success fs-2 d-block mb-2"></i>
                            <span class="text-muted">All products are sufficiently stocked</span>
                        </td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-body border-top">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="small text-muted">Top products — last 90 days</span>
                </div>
                <div class="chart-container sm mt-2"><canvas id="topProducts"></canvas></div>
            </div>
        </div>
    </div>
</div>

<?php
$currencyJs = addslashes($sym);
$pageScripts = <<<JS
var sym = '{$currencyJs}';
fetch(window.BMS.base + 'api/charts.php?type=sales_profit').then(r=>r.json()).then(function(d){
    var ctx = document.getElementById('salesChart').getContext('2d');
    new Chart(ctx, {
        data: { labels: d.labels,
            datasets: [
                { type:'bar',  label:'Sales', data:d.sales,
                  backgroundColor: window.bmsGradient(ctx, '99,102,241', .92, .55),
                  hoverBackgroundColor:'#4f46e5', borderRadius: 8, borderSkipped:false, maxBarThickness: 34, yAxisID:'y' },
                { type:'line', label:'Profit', data:d.profit, borderColor:'#10b981',
                  backgroundColor: window.bmsGradient(ctx, '16,185,129', .28, .02),
                  tension:.42, fill:true, pointRadius:3, pointBackgroundColor:'#10b981',
                  pointBorderColor:'#fff', pointBorderWidth:2, borderWidth:3, yAxisID:'y' }
            ]},
        options: { responsive:true, maintainAspectRatio:false,
            interaction:{ mode:'index', intersect:false },
            plugins:{ legend:{ position:'top', labels:{ usePointStyle:true, pointStyle:'circle', boxWidth:8 } },
                tooltip:{ callbacks:{ label:function(c){ return ' '+c.dataset.label+': '+sym+Number(c.parsed.y).toLocaleString(undefined,{minimumFractionDigits:2}); }}}},
            scales:{ y:{ beginAtZero:true, grid:{ drawTicks:false } }, x:{ grid:{ display:false } } } }
    });
});
fetch(window.BMS.base + 'api/charts.php?type=expense_breakdown').then(r=>r.json()).then(function(d){
    new Chart(document.getElementById('expenseChart'), {
        type:'doughnut',
        data:{ labels:d.labels, datasets:[{ data:d.data,
            backgroundColor:['#6366f1','#10b981','#f59e0b','#06b6d4','#a855f7','#f43f5e','#64748b','#14b8a6'],
            borderWidth:0, hoverOffset:10, spacing:2, borderRadius:6 }]},
        options:{ responsive:true, maintainAspectRatio:false, cutout:'66%',
            plugins:{ legend:{ position:'bottom', labels:{ usePointStyle:true, pointStyle:'circle', boxWidth:8 } },
            tooltip:{ callbacks:{ label:function(c){ return ' '+c.label+': '+sym+Number(c.parsed).toLocaleString(); }}}} }
    });
});
fetch(window.BMS.base + 'api/charts.php?type=top_products').then(r=>r.json()).then(function(d){
    var ctx = document.getElementById('topProducts').getContext('2d');
    new Chart(ctx, {
        type:'bar',
        data:{ labels:d.labels, datasets:[{ data:d.data,
            backgroundColor: window.bmsGradient(ctx, '6,182,212', .9, .45), borderRadius:7, borderSkipped:false, maxBarThickness: 26 }]},
        options:{ indexAxis:'y', responsive:true, maintainAspectRatio:false,
            plugins:{ legend:{ display:false } },
            scales:{ x:{ beginAtZero:true, grid:{ drawTicks:false } }, y:{ grid:{ display:false } } } }
    });
});
JS;
include __DIR__ . '/../includes/footer.php';
?>
