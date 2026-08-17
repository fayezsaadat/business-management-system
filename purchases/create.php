<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('purchases.create');

$pageTitle  = 'New Purchase';
$activeMenu = 'purchases';
$pdo = db();

$suppliers = $pdo->query("SELECT id, name, code FROM suppliers WHERE status='active' ORDER BY name")->fetchAll();
$products  = $pdo->query("SELECT id, name, sku, purchase_price, tax_rate, quantity, unit FROM products WHERE status='active' ORDER BY name")->fetchAll();
$preselect = (int)($_GET['product'] ?? 0);

$jsProducts = array_map(static fn($p) => [
    'id'    => (int)$p['id'],
    'label' => $p['name'] . ' (' . $p['sku'] . ')',
    'cost'  => (float)$p['purchase_price'],
    'tax'   => (float)$p['tax_rate'],
    'stock' => (float)$p['quantity'],
], $products);

include __DIR__ . '/../includes/header.php';
?>
<form method="post" action="save.php" id="purchaseForm">
<?= csrfField() ?>
<div class="row g-4">
    <div class="col-lg-9">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Purchase items</span>
                <button type="button" class="btn btn-sm btn-outline-primary" id="addRow"><i class="bi bi-plus-lg me-1"></i>Add item</button>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="min-width:230px">Product</th>
                            <th style="width:110px">Qty</th>
                            <th style="width:130px">Unit cost</th>
                            <th style="width:80px">Tax %</th>
                            <th class="text-end" style="width:130px">Total</th>
                            <th style="width:40px"></th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody"></tbody>
                </table>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <label class="form-label">Note</label>
                <textarea class="form-control" name="note" rows="2"></textarea>
            </div>
        </div>
    </div>

    <div class="col-lg-3">
        <div class="card mb-4">
            <div class="card-header">Purchase details</div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label required">Supplier</label>
                    <select class="form-select" name="supplier_id" required>
                        <option value="">— select —</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= (int)$s['id'] ?>"><?= e($s['name'] . ' — ' . $s['code']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label required">Purchase date</label>
                    <input class="form-control" type="date" name="purchase_date" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="mb-0">
                    <label class="form-label">Order discount</label>
                    <input class="form-control" type="number" step="0.01" min="0" name="order_discount" id="orderDisc" value="0">
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">Totals</div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Subtotal</span><strong id="sumSubtotal">0.00</strong></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Tax</span><strong id="sumTax">0.00</strong></div>
                <hr>
                <div class="d-flex justify-content-between fs-5"><span class="fw-bold">Total</span><strong id="sumTotal">0.00</strong></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Payment</div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Paid now</label>
                    <input class="form-control" type="number" step="0.01" min="0" name="paid_amount" id="paidAmount" value="0">
                </div>
                <div class="mb-3">
                    <label class="form-label">Method</label>
                    <select class="form-select" name="method">
                        <option value="cash">Cash</option><option value="bank">Bank transfer</option>
                        <option value="card">Card</option><option value="other">Other</option>
                    </select>
                </div>
                <div class="d-flex justify-content-between mb-3"><span class="text-muted">Balance due</span><strong class="text-danger" id="sumDue">0.00</strong></div>
                <button class="btn btn-primary w-100" id="submitBtn"><i class="bi bi-check2-circle me-1"></i>Save Purchase</button>
                <div class="text-muted small text-center mt-2">Stock is increased automatically.</div>
            </div>
        </div>
    </div>
</div>
</form>

<?php
$pageScripts = 'var PRODUCTS = ' . json_encode($jsProducts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) . ';
var PRESELECT = ' . $preselect . ';' . <<<'JS'

var body = document.getElementById('itemsBody');
function optionsHtml(sel) {
    return '<option value="">— select product —</option>' + PRODUCTS.map(function (p) {
        return '<option value="' + p.id + '"' + (p.id === sel ? ' selected' : '') + '>' + p.label + ' (stock: ' + p.stock + ')</option>';
    }).join('');
}
function addRow(sel) {
    var tr = document.createElement('tr');
    tr.innerHTML =
        '<td><select class="form-select form-select-sm prod" name="product_id[]" required>' + optionsHtml(sel || 0) + '</select></td>' +
        '<td><input class="form-control form-control-sm qty" type="number" step="0.01" min="0.01" name="qty[]" value="1" required></td>' +
        '<td><input class="form-control form-control-sm cost" type="number" step="0.01" min="0" name="cost[]" value="0" required></td>' +
        '<td><input class="form-control form-control-sm tax" type="text" readonly tabindex="-1"></td>' +
        '<td class="text-end fw-semibold line-total">0.00</td>' +
        '<td><button type="button" class="btn btn-sm btn-outline-danger del"><i class="bi bi-x-lg"></i></button></td>';
    body.appendChild(tr);
    if (sel) tr.querySelector('.prod').dispatchEvent(new Event('change', {bubbles: true}));
}
function recalc() {
    var subtotal = 0, tax = 0;
    body.querySelectorAll('tr').forEach(function (tr) {
        var sel = tr.querySelector('.prod');
        var p = PRODUCTS.find(function (x) { return x.id === parseInt(sel.value, 10); });
        var qty = parseFloat(tr.querySelector('.qty').value) || 0;
        var cost = parseFloat(tr.querySelector('.cost').value) || 0;
        var rate = p ? p.tax : 0;
        tr.querySelector('.tax').value = rate;
        var net = qty * cost;
        var t = net * rate / 100;
        tr.querySelector('.line-total').textContent = (net + t).toFixed(2);
        subtotal += net; tax += t;
    });
    var disc = parseFloat(document.getElementById('orderDisc').value) || 0;
    var total = Math.max(0, subtotal + tax - disc);
    var paid = parseFloat(document.getElementById('paidAmount').value) || 0;
    document.getElementById('sumSubtotal').textContent = subtotal.toFixed(2);
    document.getElementById('sumTax').textContent = tax.toFixed(2);
    document.getElementById('sumTotal').textContent = total.toFixed(2);
    document.getElementById('sumDue').textContent = Math.max(0, total - paid).toFixed(2);
}
body.addEventListener('change', function (ev) {
    if (ev.target.classList.contains('prod')) {
        var p = PRODUCTS.find(function (x) { return x.id === parseInt(ev.target.value, 10); });
        if (p) ev.target.closest('tr').querySelector('.cost').value = p.cost;
    }
    recalc();
});
body.addEventListener('input', recalc);
body.addEventListener('click', function (ev) {
    var btn = ev.target.closest('.del');
    if (btn) { btn.closest('tr').remove(); recalc(); }
});
document.getElementById('addRow').addEventListener('click', function () { addRow(); });
document.getElementById('paidAmount').addEventListener('input', recalc);
document.getElementById('orderDisc').addEventListener('input', recalc);
document.getElementById('purchaseForm').addEventListener('submit', function (ev) {
    var ok = false, bad = false;
    body.querySelectorAll('tr').forEach(function (tr) {
        ok = true;
        if (!tr.querySelector('.prod').value) bad = true;
    });
    if (!ok || bad) { ev.preventDefault(); alert('Add at least one item and select a product for every row.'); return; }
    document.getElementById('submitBtn').disabled = true;
});
addRow(PRESELECT || undefined);
JS;
include __DIR__ . '/../includes/footer.php';
?>
