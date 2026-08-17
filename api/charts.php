<?php
/**
 * JSON chart data for the dashboard.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
if (!can('dashboard.view')) { http_response_code(403); exit('{}'); }

header('Content-Type: application/json');
$pdo  = db();
$type = $_GET['type'] ?? '';

/* helper: last N month keys like ['2025-09', ...] */
$months = [];
for ($m = 11; $m >= 0; $m--) {
    $months[] = date('Y-m', strtotime("first day of -$m months"));
}
$monthLabels = array_map(static fn($mm) => date('M Y', strtotime($mm . '-01')), $months);
$start = $months[0] . '-01';

switch ($type) {

    case 'sales_profit': {
        $sales = array_fill_keys($months, 0.0);
        $profit = array_fill_keys($months, 0.0);

        $stmt = $pdo->prepare(
            "SELECT DATE_FORMAT(s.sale_date,'%Y-%m') ym, SUM(s.total) total
             FROM sales s JOIN invoices i ON i.sale_id = s.id
             WHERE i.status <> 'cancelled' AND s.sale_date >= ?
             GROUP BY ym"
        );
        $stmt->execute([$start]);
        foreach ($stmt->fetchAll() as $r) $sales[$r['ym']] = (float)$r['total'];

        $stmt = $pdo->prepare(
            "SELECT DATE_FORMAT(s.sale_date,'%Y-%m') ym,
                    SUM(si.unit_price*si.quantity - si.discount_amount - si.cost_price*si.quantity) profit
             FROM sale_items si
             JOIN sales s ON s.id = si.sale_id
             JOIN invoices i ON i.sale_id = s.id
             WHERE i.status <> 'cancelled' AND s.sale_date >= ?
             GROUP BY ym"
        );
        $stmt->execute([$start]);
        foreach ($stmt->fetchAll() as $r) $profit[$r['ym']] = round((float)$r['profit'], 2);

        echo json_encode(['labels' => $monthLabels, 'sales' => array_values($sales), 'profit' => array_values($profit)]);
        break;
    }

    case 'expense_breakdown': {
        $rows = $pdo->query(
            "SELECT ec.name, SUM(e.amount) total
             FROM expenses e JOIN expense_categories ec ON ec.id = e.category_id
             WHERE e.expense_date >= DATE_FORMAT(CURDATE(), '%Y-01-01')
             GROUP BY ec.name ORDER BY total DESC LIMIT 8"
        )->fetchAll();
        echo json_encode([
            'labels' => array_column($rows, 'name'),
            'data'   => array_map(static fn($r) => (float)$r['total'], $rows),
        ]);
        break;
    }

    case 'top_products': {
        $rows = $pdo->query(
            "SELECT p.name, SUM(si.quantity) qty
             FROM sale_items si
             JOIN products p ON p.id = si.product_id
             JOIN sales s ON s.id = si.sale_id
             JOIN invoices i ON i.sale_id = s.id
             WHERE i.status <> 'cancelled' AND s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
             GROUP BY p.id ORDER BY qty DESC LIMIT 5"
        )->fetchAll();
        echo json_encode([
            'labels' => array_column($rows, 'name'),
            'data'   => array_map(static fn($r) => (float)$r['qty'], $rows),
        ]);
        break;
    }

    case 'cash_flow': {
        $in  = array_fill_keys($months, 0.0);
        $out = array_fill_keys($months, 0.0);
        $stmt = $pdo->prepare(
            "SELECT DATE_FORMAT(payment_date,'%Y-%m') ym, type, SUM(amount) total
             FROM payments WHERE payment_date >= ? GROUP BY ym, type"
        );
        $stmt->execute([$start]);
        foreach ($stmt->fetchAll() as $r) {
            if ($r['type'] === 'in')  $in[$r['ym']]  = (float)$r['total'];
            else                      $out[$r['ym']] = (float)$r['total'];
        }
        echo json_encode(['labels' => $monthLabels, 'in' => array_values($in), 'out' => array_values($out)]);
        break;
    }

    default:
        echo json_encode(['error' => 'unknown type']);
}
