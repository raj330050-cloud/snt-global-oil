<?php
require_once "../config/config.php";
require_once "../config/database.php";
require_once "../config/session.php";
require_once "../config/functions.php";
require_once "../config/auth.php";
requireLogin();

$page_title = "New Bill";

// Generate next invoice number
$stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(invoice_number, 5) AS UNSIGNED)) as max_n FROM invoices");
$row  = $stmt->fetch();
$next = ($row['max_n'] ?? 0) + 1;
$inv_no = 'SCF-' . str_pad($next, 4, '0', STR_PAD_LEFT);

// Fetch active products with sold qty
$products = $pdo->query("
    SELECT p.*, COALESCE(SUM(ii.quantity),0) AS sold_qty
    FROM products p
    LEFT JOIN invoice_items ii ON ii.product_id = p.id
    WHERE p.status='active'
    GROUP BY p.id
    ORDER BY p.product_name
")->fetchAll();

// Handle POST - save bill
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_bill'])) {
    $customer_name  = sanitize($_POST['customer_name'] ?? '');
    $phone          = sanitize($_POST['phone'] ?? '');
    $bill_date      = $_POST['bill_date'] ?? date('Y-m-d');
    $items          = json_decode($_POST['items_json'] ?? '[]', true);
    $paid_amount    = floatval($_POST['paid_amount'] ?? 0);
    $payment_method = sanitize($_POST['payment_method'] ?? 'cash');

    if (empty($items)) {
        $_SESSION['error'] = 'Please add at least one product to the bill.';
        header('Location: new-bill.php'); exit();
    }

    // Find or create customer
    $cust_id = null;
    if (!empty($customer_name)) {
        $cs = $pdo->prepare("SELECT id FROM customers WHERE customer_name=? LIMIT 1");
        $cs->execute([$customer_name]);
        $cust = $cs->fetch();
        if ($cust) {
            $cust_id = $cust['id'];
        } else {
            // Auto-generate customer code
            $cq = $pdo->query("SELECT MAX(CAST(SUBSTRING(customer_code,4) AS UNSIGNED)) as mx FROM customers")->fetch();
            $cc = 'CUS' . str_pad(($cq['mx'] ?? 0) + 1, 3, '0', STR_PAD_LEFT);
            $pdo->prepare("INSERT INTO customers (customer_code,customer_name,phone,status,created_by) VALUES (?,?,?,'active',?)")
                ->execute([$cc, $customer_name, $phone, $_SESSION['user_id']]);
            $cust_id = $pdo->lastInsertId();
        }
    }

    // Compute totals
    $subtotal = 0;
    foreach ($items as $item) {
        $subtotal += floatval($item['qty']) * floatval($item['price']);
    }
    $gst_pct  = floatval($_POST['gst_percentage'] ?? 5);
    $tax_amt  = round($subtotal * $gst_pct / 100, 2);
    $total    = round($subtotal + $tax_amt, 2);
    $due      = max(0, $total - $paid_amount);
    $pay_status = $paid_amount >= $total ? 'paid' : ($paid_amount > 0 ? 'partial' : 'pending');

    try {
        // Insert invoice
        $pdo->prepare("INSERT INTO invoices
            (invoice_number, customer_id, invoice_date, subtotal, tax_amount, total_amount,
             paid_amount, due_amount, payment_method, payment_status, created_by)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$inv_no, $cust_id, $bill_date, $subtotal, $tax_amt, $total,
                       $paid_amount, $due, $payment_method, $pay_status, $_SESSION['user_id']]);
        $inv_id = $pdo->lastInsertId();

        // Insert items & update stock
        foreach ($items as $item) {
            $pid   = (int)$item['id'];
            $qty   = floatval($item['qty']);
            $price = floatval($item['price']);
            $total_price = round($qty * $price, 2);

            $pdo->prepare("INSERT INTO invoice_items (invoice_id,product_id,quantity,unit_price,total_price) VALUES (?,?,?,?,?)")
                ->execute([$inv_id, $pid, $qty, $price, $total_price]);

            // Deduct stock
            $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id=?")
                ->execute([$qty, $pid]);
        }

        logActivity($_SESSION['user_id'], 'create_bill', "Created bill: $inv_no");
        $_SESSION['message'] = "Bill $inv_no saved successfully!";
        header("Location: invoice.php?id=$inv_id"); exit();

    } catch (PDOException $e) {
        $bill_error = 'Error saving bill: ' . $e->getMessage();
    }
}

include "../includes/header.php";
?>
<style>
/* ── POS Page Reset ─── */
* { box-sizing: border-box; }
body { overflow-x: hidden; }

/* ── Top Bar ─────────── */
.pos-topbar {
    background: linear-gradient(90deg, #2c3e50 0%, #1a252f 100%);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 24px;
    margin: -20px -20px 0 -20px;
}
.pos-topbar-brand {
    font-size: 16px;
    font-weight: 800;
    letter-spacing: 1px;
    text-transform: uppercase;
    display: flex;
    align-items: center;
    gap: 8px;
}
.pos-topbar-center {
    font-size: 14px;
    font-weight: 600;
}
.pos-topbar-center span { color: #4ade80; font-weight: 800; }
.pos-back-btn {
    background: #e67e22;
    color: #fff !important;
    border: none;
    border-radius: 8px;
    padding: 8px 16px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: opacity 0.2s;
}
.pos-back-btn:hover { opacity: 0.88; }

/* ── POS Layout ────────── */
.pos-wrap {
    display: flex;
    gap: 0;
    margin: 0 -20px;
    overflow: hidden;
    align-items: flex-start;
}

/* Left: products */
.pos-left {
    flex: 1;
    background: var(--bg-main, #f4f6f8);
    padding: 18px 20px;
    overflow: hidden;
}
.pos-left::-webkit-scrollbar { display: none; }
.pos-search {
    width: 100%;
    padding: 12px 16px 12px 40px;
    border: none;
    border-radius: 30px;
    background: #fff;
    font-size: 14px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    margin-bottom: 18px;
    outline: none;
}
.pos-search-wrap {
    position: relative;
    margin-bottom: 16px;
}
.pos-search-wrap i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #aaa;
    font-size: 14px;
}

/* Product grid */
.prod-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(155px, 1fr));
    gap: 14px;
}
.prod-card {
    background: var(--card-bg, #ffffff);
    border: 1px solid var(--border-color, #e2e8f0);
    border-radius: 18px;
    overflow: hidden;
    cursor: pointer;
    transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.04);
}
.prod-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 28px rgba(184, 134, 11, 0.14);
    border-color: #b8860b;
}
.prod-img-wrap {
    position: relative;
    width: 100%;
    height: 130px;
    background: var(--bg-main, #f8fafc);
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 12px;
    border-bottom: 1px solid var(--border-color, #f1f5f9);
}
.prod-img-wrap img {
    max-height: 105px;
    width: auto;
    max-width: 100%;
    object-fit: contain;
    transition: transform 0.3s ease;
    filter: drop-shadow(0 4px 8px rgba(0,0,0,0.06));
}
.prod-card:hover .prod-img-wrap img {
    transform: scale(1.08);
}
.prod-info {
    padding: 12px;
    text-align: center;
    background: var(--card-bg, #ffffff);
}
.prod-name {
    font-size: 14px;
    font-weight: 700;
    color: var(--text-primary, #111827);
    margin: 0 0 4px;
    line-height: 1.25;
}
.prod-price {
    color: #b8860b;
    font-weight: 800;
    font-size: 15px;
    margin: 0;
}

/* Right: bill panel */
.pos-right {
    width: 360px;
    min-width: 340px;
    background: #fff;
    border-left: 1px solid #e5e7eb;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.pos-right::-webkit-scrollbar { display: none; }

/* Customer section */
.cust-section {
    background: linear-gradient(90deg, #2c3e50, #1a252f);
    color: #fff;
    padding: 14px 18px;
}
.cust-section label {
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.7px;
    color: rgba(255,255,255,0.7);
    text-transform: uppercase;
    display: block;
    margin-bottom: 4px;
}
.cust-title {
    font-size: 13px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 7px;
}
.cust-row { display: flex; gap: 10px; margin-bottom: 10px; align-items: center; }
.cust-input {
    flex: 1;
    height: 40px;
    padding: 0 12px;
    border-radius: 8px;
    border: none;
    font-size: 13px;
    background: #fff;
    color: #1a1a2e;
    outline: none;
    box-sizing: border-box;
    margin: 0;
    line-height: 40px;
}
.cust-input:focus { box-shadow: 0 0 0 2px #4ade80; }
.cust-full { width: 100%; margin-bottom: 10px; }

/* Cart section */
.cart-section {
    padding: 14px 18px;
    overflow: hidden;
}
.cart-section::-webkit-scrollbar { display: none; }
.cart-head {
    display: grid;
    grid-template-columns: 1fr auto auto;
    gap: 8px;
    font-size: 11px;
    font-weight: 700;
    color: #888;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding-bottom: 8px;
    border-bottom: 1px solid #eee;
    margin-bottom: 8px;
}
.cart-empty {
    text-align: center;
    padding: 30px 10px;
    color: #ccc;
}
.cart-empty i { font-size: 36px; display: block; margin-bottom: 8px; }
.cart-empty p { font-size: 13px; }

/* Cart item */
.cart-item {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 8px 0;
    border-bottom: 1px solid #f5f5f5;
    flex-wrap: nowrap;
    min-width: 0;
}
.ci-info { flex: 1; min-width: 0; overflow: hidden; }
.ci-name { font-size: 12px; font-weight: 600; color: #333; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ci-price { font-size: 11px; color: #888; }
.ci-qty {
    display: flex;
    align-items: center;
    gap: 3px;
    flex-shrink: 0;
}
.ci-qty button {
    width: 22px; height: 22px;
    border: 1px solid #ddd;
    background: #f5f5f5;
    border-radius: 5px;
    font-size: 13px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
    flex-shrink: 0;
}
.ci-qty input {
    width: 32px;
    text-align: center;
    border: 1px solid #ddd;
    border-radius: 5px;
    padding: 2px;
    font-size: 12px;
}
.ci-total { font-size: 12px; font-weight: 700; color: #1a1a2e; flex-shrink: 0; min-width: 52px; text-align: right; }
.ci-remove {
    background: none;
    border: none;
    color: #dc2626;
    cursor: pointer;
    font-size: 12px;
    padding: 0;
    flex-shrink: 0;
}

/* Totals */
.totals-section {
    padding: 14px 18px;
    border-top: 1px solid #eee;
}
.total-row {
    display: flex;
    justify-content: space-between;
    font-size: 14px;
    color: #555;
    margin-bottom: 6px;
}
.grand-row {
    display: flex;
    justify-content: space-between;
    font-size: 17px;
    font-weight: 800;
    color: #1a1a2e;
    margin-top: 8px;
    padding-top: 8px;
    border-top: 2px solid #eee;
}
.grand-row span:last-child { color: #2c7a2c; }

/* Payment section */
.pay-section {
    padding: 12px 18px 18px;
}
.pay-section label {
    font-size: 11px;
    font-weight: 700;
    color: #888;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: block;
    margin-bottom: 5px;
}
.pay-row { display: flex; gap: 8px; margin-bottom: 10px; }
.pay-input {
    flex: 1;
    padding: 10px 12px;
    border: 1.5px solid #ddd;
    border-radius: 8px;
    font-size: 14px;
    outline: none;
}
.pay-input:focus { border-color: #2c3e50; }
.pay-select {
    flex: 1;
    padding: 10px 12px;
    border: 1.5px solid #ddd;
    border-radius: 8px;
    font-size: 14px;
    outline: none;
    background: #fff;
}
.btn-save-bill {
    width: 100%;
    background: linear-gradient(90deg, #2c3e50, #1a252f);
    color: #fff;
    border: none;
    border-radius: 10px;
    padding: 14px;
    font-size: 15px;
    font-weight: 800;
    cursor: pointer;
    transition: opacity 0.2s, transform 0.18s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
.btn-save-bill:hover { opacity: 0.88; transform: translateY(-1px); }
</style>

<?php include "../includes/sidebar.php"; ?>

<!-- Top Bar -->
<div class="pos-topbar">
    <div class="pos-topbar-brand">
        <i class="fas fa-cash-register"></i> POS Billing System
    </div>
    <div class="pos-topbar-center">
        Bill No: <span id="billNoDisplay"><?php echo $inv_no; ?></span>
    </div>
    <a href="billing.php" class="pos-back-btn">
        <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>
</div>

<?php if (!empty($bill_error)): ?>
<div class="alert alert-danger" style="margin:10px 0;border-radius:8px;">
    <i class="fas fa-exclamation-circle me-2"></i><?php echo $bill_error; ?>
</div>
<?php endif; ?>

<!-- POS Layout -->
<form method="POST" id="billForm">
<input type="hidden" name="save_bill" value="1">
<input type="hidden" name="items_json" id="itemsJson" value="[]">

<div class="pos-wrap">

    <!-- LEFT: Products -->
    <div class="pos-left">
        <div class="mb-4">
            <input type="text" class="form-control search-pill-input fs-6" id="searchInput" placeholder="🔍 Search menu items...">
        </div>

        <div class="prod-grid" id="prodGrid">
            <?php foreach ($products as $p):
                $remaining = (float)$p['stock_quantity'];
                $unit = htmlspecialchars($p['unit']);
                $imgUrl = getProductImagePath($p['id']);
            ?>
            <div class="prod-card"
                 data-id="<?php echo $p['id']; ?>"
                 data-name="<?php echo htmlspecialchars($p['product_name']); ?>"
                 data-price="<?php echo $p['selling_price']; ?>"
                 data-unit="<?php echo $unit; ?>"
                 data-stock="<?php echo $remaining; ?>"
                 data-search="<?php echo strtolower(htmlspecialchars($p['product_name'])); ?>"
                 onclick="addToCart(this)">
                <div class="prod-img-wrap">
                    <img src="<?php echo $imgUrl; ?>" alt="<?php echo htmlspecialchars($p['product_name']); ?>">
                </div>
                <div class="prod-info">
                    <p class="prod-name"><?php echo htmlspecialchars(trim(preg_replace('/\s+\d+\s*(l|litre|litres|ml|kg)\b/i', '', $p['product_name']))); ?></p>
                    <p class="prod-price">₹<?php echo number_format($p['selling_price'], 2); ?> / <?php echo !empty($unit) ? $unit : 'Litre'; ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- RIGHT: Bill Panel -->
    <div class="pos-right">

        <!-- Customer Details -->
        <div class="cust-section">
            <div class="cust-title" style="font-family: 'Playfair Display', Georgia, serif; color: #b8860b; font-size: 18px;">
                <i class="fas fa-shopping-basket"></i> Order Summary
            </div>
            <div class="cust-row">
                <input class="cust-input" type="text" name="customer_name" placeholder="Customer Name" oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')" required>
                <input class="cust-input" type="text" name="phone" placeholder="Mobile No" maxlength="10" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
            </div>
        </div>

        <!-- Cart Items -->
        <div class="cart-section">
            <div id="cartItems">
                <div class="cart-empty" id="emptyCart" style="padding: 40px 10px;">
                    <i class="fas fa-shopping-basket" style="font-size: 42px; color: #cbd5e1;"></i>
                    <p style="font-size: 15px; font-weight: 600; color: #64748b; margin-top: 10px;">Add items to start</p>
                </div>
            </div>
        </div>

        <!-- Totals -->
        <div class="totals-section">
            <div class="total-row"><span>Subtotal</span><span id="subtotalAmt" style="font-weight: 700; color: #111827;">₹ 0.00</span></div>
            <div class="total-row" style="align-items:center;">
                <span style="display:flex;align-items:center;gap:4px;">
                    GST (<input type="number" name="gst_percentage" id="gstPctInput" value="5" min="0" max="100" step="0.5" style="width:48px;padding:2px 4px;border:1px solid #ccc;border-radius:4px;font-size:12px;text-align:center;" oninput="updateTotals()" onchange="updateTotals()">%)
                </span>
                <span id="gstAmt" style="font-weight: 700; color: #111827;">₹ 0.00</span>
            </div>
            <hr style="border-color: #b8860b; margin: 12px 0;">
            <div class="grand-row" style="font-size: 20px;"><span>Total</span><span id="grandTotal" style="color: #111827;">₹ 0.00</span></div>

            <div class="total-row mt-2" style="display:flex; justify-content:space-between; align-items:center;">
                <span style="font-weight: 600; color: #475569;">Paid Amount</span>
                <div style="display:flex; align-items:center; gap:4px;">
                    <span style="font-weight: 700; color: #111827;">₹</span>
                    <input type="number" step="0.01" min="0" name="paid_amount" id="paidAmt" class="form-control form-control-sm text-end fw-bold" style="width: 100px; border-radius: 6px; border: 1px solid #cbd5e1;" placeholder="0.00" oninput="updateTotals()" onchange="updateTotals()">
                </div>
            </div>

            <div class="total-row mt-2" style="display:flex; justify-content:space-between; align-items:center;">
                <span style="font-weight: 700; color: #111827;">Balance</span>
                <span id="lblBalance" class="fw-bold fs-6 text-success">Nil</span>
            </div>
        </div>

        <!-- Payment Actions matching Screenshot -->
        <div class="pay-section">
            <input type="hidden" name="payment_method" value="cash">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-success flex-grow-1 fw-bold rounded-pill py-2 shadow-sm d-flex align-items-center justify-content-center gap-1">
                    <i class="fas fa-check-circle"></i> Save & Print
                </button>
                <a href="billing.php" class="btn btn-danger fw-bold rounded-pill py-2 px-3 shadow-sm d-flex align-items-center justify-content-center gap-1">
                    <i class="fas fa-trash"></i> Cancel
                </a>
            </div>
        </div>

    </div>
</div>
</form>

<script>
// ── Cart state ──────────────────────────────
let cart = {};   // { id: { id, name, price, unit, qty } }

function addToCart(el) {
    const id    = el.dataset.id;
    const name  = el.dataset.name;
    const price = parseFloat(el.dataset.price);
    const unit  = el.dataset.unit;
    const stock = parseFloat(el.dataset.stock);

    if (cart[id]) {
        if (cart[id].qty + 1 > stock) {
            alert('Not enough stock!'); return;
        }
        cart[id].qty += 1;
    } else {
        cart[id] = { id, name, price, unit, qty: 1, stock };
    }
    renderCart();
}

function removeFromCart(id) {
    delete cart[id];
    renderCart();
}

function updateQty(id, delta) {
    if (!cart[id]) return;
    const newQty = cart[id].qty + delta;
    if (newQty <= 0) { removeFromCart(id); return; }
    if (newQty > cart[id].stock) { alert('Not enough stock!'); return; }
    cart[id].qty = newQty;
    renderCart();
}

function setQty(id, val) {
    if (!cart[id]) return;
    const q = parseFloat(val) || 0;
    if (q <= 0) { removeFromCart(id); return; }
    if (q > cart[id].stock) { alert('Not enough stock!'); return; }
    cart[id].qty = q;
    renderCart();
}

function renderCart() {
    const container = document.getElementById('cartItems');
    const empty     = document.getElementById('emptyCart');
    const keys      = Object.keys(cart);

    if (keys.length === 0) {
        container.innerHTML = `<div class="cart-empty" id="emptyCart">
            <i class="fas fa-shopping-basket"></i><p>No items added yet</p></div>`;
        updateTotals(0);
        document.getElementById('itemsJson').value = '[]';
        return;
    }

    let html = '';
    let subtotal = 0;
    keys.forEach(id => {
        const item  = cart[id];
        const total = item.qty * item.price;
        subtotal   += total;
        html += `
        <div class="cart-item">
            <div class="ci-info">
                <div class="ci-name">${item.name}</div>
                <div class="ci-price">₹${item.price.toFixed(2)} / ${item.unit}</div>
            </div>
            <div class="ci-qty">
                <button type="button" onclick="updateQty('${id}', -1)">−</button>
                <input type="number" value="${item.qty}" min="0.01" step="0.01"
                       onchange="setQty('${id}', this.value)">
                <button type="button" onclick="updateQty('${id}', 1)">+</button>
            </div>
            <span class="ci-total">₹${total.toFixed(2)}</span>
            <button type="button" class="ci-remove" onclick="removeFromCart('${id}')">
                <i class="fas fa-times"></i>
            </button>
        </div>`;
    });

    container.innerHTML = html;
    updateTotals(subtotal);

    // Serialize cart for form
    const arr = keys.map(id => ({
        id:    cart[id].id,
        name:  cart[id].name,
        price: cart[id].price,
        qty:   cart[id].qty
    }));
    document.getElementById('itemsJson').value = JSON.stringify(arr);
}

let lastSubtotal = 0;
function updateTotals(subtotal) {
    if (subtotal !== undefined) lastSubtotal = subtotal;
    const gstInput = document.getElementById('gstPctInput');
    const gstPct   = parseFloat(gstInput ? gstInput.value : 5) || 0;
    const gst      = lastSubtotal * (gstPct / 100);
    const grand    = lastSubtotal + gst;

    const paidInput = document.getElementById('paidAmt');
    const paidVal   = parseFloat(paidInput ? paidInput.value : 0) || 0;
    const balance   = grand - paidVal;

    document.getElementById('subtotalAmt').textContent = '₹ ' + lastSubtotal.toFixed(2);
    document.getElementById('gstAmt').textContent      = '₹ ' + gst.toFixed(2);
    document.getElementById('grandTotal').textContent  = '₹ ' + grand.toFixed(2);

    const balanceEl = document.getElementById('lblBalance');
    if (balanceEl) {
        if (grand <= 0 || paidVal >= grand || balance <= 0) {
            balanceEl.innerHTML = '<span class="text-success fw-bold">Nil</span>';
        } else {
            balanceEl.innerHTML = '<span class="text-danger fw-bold">₹ ' + balance.toFixed(2) + '</span>';
        }
    }
}

// ── Search ──────────────────────────────────
document.getElementById('searchInput').addEventListener('input', function() {
    const q = this.value.toLowerCase().trim();
    document.querySelectorAll('.prod-card').forEach(card => {
        card.style.display = card.dataset.search.includes(q) ? '' : 'none';
    });
});

// ── Form validation ─────────────────────────
document.getElementById('billForm').addEventListener('submit', function(e) {
    const items = JSON.parse(document.getElementById('itemsJson').value || '[]');
    if (!items.length) {
        e.preventDefault();
        alert('Please add at least one product to the bill!');
    }
});
</script>

<?php include "../includes/footer.php"; ?>
