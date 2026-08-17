<?php
require_once __DIR__ . '/../includes/auth.php';
requirePermission('sales.create');

$pageTitle  = 'New Sale';
$activeMenu = 'sales';
$pdo = db();

$customers = $pdo->query("SELECT id, name, code, phone FROM customers WHERE status='active' ORDER BY name")->fetchAll();
$products  = $pdo->query(
    "SELECT id, name, sku, selling_price, purchase_price, tax_rate, quantity, unit FROM products WHERE status='active' ORDER BY name"
)->fetchAll();

$jsProducts = array_map(static fn($p) => [
    'id'    => (int)$p['id'],
    'label' => $p['name'] . ' (' . $p['sku'] . ')',
    'price' => (float)$p['selling_price'],
    'tax'   => (float)$p['tax_rate'],
    'stock' => (float)$p['quantity'],
    'unit'  => $p['unit'],
], $products);

include __DIR__ . '/../includes/header.php';
?>
<form method="post" action="save.php" id="saleForm">
<?= csrfField() ?>
<div class="row g-4">
    <div class="col-lg-9">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Sale items</span>
                <button type="button" class="btn btn-sm btn-outline-primary" id="addRow"><i class="bi bi-plus-lg me-1"></i>Add item</button>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0" id="itemsTable">
                    <thead>
                        <tr>
                            <th style="min-width:230px">Product</th>
                            <th style="width:110px">Qty</th>
                            <th style="width:130px">Unit price</th>
                            <th style="width:120px">Discount</th>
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
                <textarea class="form-control" name="note" rows="2" placeholder="Optional note for this sale…"></textarea>
            </div>
        </div>
    </div>

    <div class="col-lg-3">
        <div class="card mb-4">
            <div class="card-header">Sale details</div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Customer</label>
                    <select class="form-select" name="customer_id">
                        <option value="">Walk-in customer</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= e($c['name'] . ' — ' . $c['code']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label required">Sale date</label>
                    <input class="form-control" type="date" name="sale_date" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="mb-0">
                    <label class="form-label">Due date</label>
                    <input class="form-control" type="date" name="due_date">
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">Totals</div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Subtotal</span><strong id="sumSubtotal">0.00</strong></div>
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Discount</span><strong id="sumDiscount">0.00</strong></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Tax</span><strong id="sumTax">0.00</strong></div>
                <hr>
                <div class="d-flex justify-content-between fs-5 mb-3"><span class="fw-bold">Grand total</span><strong id="sumTotal">0.00</strong></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Payment</div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Amount paid now</label>
                    <input class="form-control" type="number" step="0.01" min="0" name="paid_amount" id="paidAmount" value="0">
                    <div class="form-text">Leave 0 for a fully unpaid (pending) invoice.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Payment method</label>
                    <select class="form-select" name="method">
                        <option value="cash">Cash</option>
                        <option value="bank">Bank transfer</option>
                        <option value="card">Card</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="d-flex justify-content-between mb-3"><span class="text-muted">Balance due</span><strong class="text-danger" id="sumDue">0.00</strong></div>
                <button class="btn btn-primary w-100" id="submitBtn"><i class="bi bi-check2-circle me-1"></i>Create Sale &amp; Invoice</button>
            </div>
        </div>
    </div>
</div>
</form>

<?php
$pageScripts = 'var PRODUCTS = ' . json_encode($jsProducts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) . ';' . <<<'JS'

var body = document.getElementById('itemsBody');

function productOptions() {
    return '<option value="">— select product —</option>' + PRODUCTS.map(function (p) {
        return '<option value="' + p.id + '">' + p.label + ' (stock: ' + p.stock + ')</option>';
    }).join('');
}

function addRow() {
    var tr = document.createElement('tr');
    tr.innerHTML =
        '<td><select class="form-select form-select-sm prod" name="product_id[]" required>' + productOptions() + '</select>' +
        '<div class="form-text stock-hint"></div></td>' +
        '<td><input class="form-control form-control-sm qty" type="number" step="0.01" min="0.01" name="qty[]" value="1" required></td>' +
        '<td><input class="form-control form-control-sm price" type="number" step="0.01" min="0" name="price[]" value="0" required></td>' +
        '<td><input class="form-control form-control-sm disc" type="number" step="0.01" min="0" name="discount[]" value="0"></td>' +
        '<td><input class="form-control form-control-sm tax" type="text" readonly tabindex="-1"></td>' +
        '<td class="text-end fw-semibold line-total">0.00</td>' +
        '<td><button type="button" class="btn btn-sm btn-outline-danger del"><i class="bi bi-x-lg"></i></button></td>';
    body.appendChild(tr);
}

function recalc() {
    var subtotal = 0, discount = 0, tax = 0, total = 0;
    body.querySelectorAll('tr').forEach(function (tr) {
        var sel   = tr.querySelector('.prod');
        var p     = PRODUCTS.find(function (x) { return x.id === parseInt(sel.value, 10); });
        var qty   = parseFloat(tr.querySelector('.qty').value) || 0;
        var price = parseFloat(tr.querySelector('.price').value) || 0;
        var disc  = Math.min(parseFloat(tr.querySelector('.disc').value) || 0, qty * price);
        var rate  = p ? p.tax : 0;
        tr.querySelector('.tax').value = rate;
        var hint = tr.querySelector('.stock-hint');
        if (p) {
            hint.textContent = 'Stock: ' + p.stock + ' ' + p.unit;
            hint.className = 'form-text stock-hint ' + (qty > p.stock ? 'text-danger fw-bold' : 'text-muted');
        } else { hint.textContent = ''; }
        var net = qty * price - disc;
        var lineTax = net * rate / 100;
        var lineTotal = net + lineTax;
        tr.querySelector('.line-total').textContent = lineTotal.toFixed(2);
        subtotal += qty * price; discount += disc; tax += lineTax; total += lineTotal;
    });
    var paid = parseFloat(document.getElementById('paidAmount').value) || 0;
    document.getElementById('sumSubtotal').textContent = subtotal.toFixed(2);
    document.getElementById('sumDiscount').textContent = discount.toFixed(2);
    document.getElementById('sumTax').textContent      = tax.toFixed(2);
    document.getElementById('sumTotal').textContent    = total.toFixed(2);
    document.getElementById('sumDue').textContent      = Math.max(0, total - paid).toFixed(2);
}

body.addEventListener('change', function (ev) {
    if (ev.target.classList.contains('prod')) {
        var p = PRODUCTS.find(function (x) { return x.id === parseInt(ev.target.value, 10); });
        if (p) ev.target.closest('tr').querySelector('.price').value = p.price;
    }
    recalc();
});
body.addEventListener('input', recalc);
body.addEventListener('click', function (ev) {
    var btn = ev.target.closest('.del');
    if (btn) { btn.closest('tr').remove(); recalc(); }
});
document.getElementById('addRow').addEventListener('click', addRow);
document.getElementById('paidAmount').addEventListener('input', recalc);
document.getElementById('saleForm').addEventListener('submit', function (ev) {
    if (!body.querySelectorAll('tr').length) { ev.preventDefault(); alert('Add at least one product.'); return; }
    var bad = false;
    body.querySelectorAll('tr').forEach(function (tr) {
        if (!tr.querySelector('.prod').value) bad = true;
    });
    if (bad) { ev.preventDefault(); alert('Select a product for every row.'); }
    document.getElementById('submitBtn').disabled = true;
});
addRow();
JS;
include __DIR__ . '/../includes/footer.php';
?>
