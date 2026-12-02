<?php
require_once "authorize.php";
authorize(['admin', 'manager', 'cashier']);
require_once "conn.php";

$products =$conn->query("SELECT id, sku, barcode, name, selling_price, stock_qty FROM products ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Terminal | EduStock POS</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include "navbar.php"; ?>

<div class="pos-layout">
    <!-- LEFT PANEL: PRODUCT CATALOG -->
    <div class="pos-panel">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <h3 style="margin:0; border:none; padding:0;">School Supply Catalog</h3>
            <input type="text" id="searchInput" placeholder="Search name, SKU or barcode..." style="max-width:260px;">
        </div>

        <p class="muted">Scan a barcode and press Enter, or select an item below.</p><div class="product-grid" id="productGrid">
            <?php while ($p =$products->fetch_assoc()): ?>
                <div class="product-card"
                     data-name="<?= strtolower(htmlspecialchars($p['name'] . ' ' .$p['sku'] . ' ' . ($p['barcode'] ?? ''))) ?>"
                     data-barcode="<?= htmlspecialchars($p['barcode'] ?? '') ?>"
                     data-sku="<?= htmlspecialchars($p['sku']) ?>"
                     onclick="addToCart(<?= (int)$p['id'] ?>, <?= htmlspecialchars(json_encode($p['name'], JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8') ?>, <?= (float)$p['selling_price'] ?>, <?= (int)$p['stock_qty'] ?>)">
                    <div class="sku"><?= htmlspecialchars($p['sku']) ?> · <?= htmlspecialchars($p['barcode'] ?? 'No barcode') ?></div>
                    <div class="name"><?= htmlspecialchars($p['name']) ?></div>
                    <div class="price">₱<?= number_format($p['selling_price'], 2) ?></div>
                    <div class="stock">
                        <?= $p['stock_qty'] > 0 ? "Stock: " . $p['stock_qty'] : "<span style='color:var(--danger);font-weight:600;'>Out of Stock</span>" ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- RIGHT PANEL: CURRENT ORDER / CHECKOUT -->
    <div class="pos-panel" style="display:flex; flex-direction:column; justify-content:space-between;">
        <div>
            <h3 style="margin:0 0 14px; border-bottom:1px solid var(--border); padding-bottom:10px;">Current Order</h3>
            <div style="max-height: 300px; overflow-y:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th style="width:75px;">Qty</th>
                            <th>Total</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="cartBody">
                        <tr><td colspan="4" style="text-align:center; color:var(--text-muted);">No items added yet.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div style="border-top:2px solid var(--border); padding-top:16px; margin-top:16px;">
            <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:15px;">
                <span>Subtotal:</span>
                <strong id="subtotalDisplay">₱0.00</strong>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:12px;">
                <div>
                    <label style="font-size:12px; font-weight:600; color:var(--text-muted);">Discount (₱)</label>
                    <input type="number" id="discountInput" value="0" min="0" step="0.01" oninput="renderCart()">
                </div>
                <div>
                    <label style="font-size:12px; font-weight:600; color:var(--text-muted);">Payment Method</label>
                    <select id="paymentMethod">
                        <option value="Cash">Cash</option>
                        <option value="GCash">GCash</option>
                        <option value="Card">Card</option>
                    </select>
                </div>
            </div>

            <div style="display:flex; justify-content:space-between; font-size:20px; font-weight:700; color:var(--primary); margin-bottom:12px;">
                <span>Total Due:</span>
                <span id="totalDisplay">₱0.00</span>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:16px; align-items:center;">
                <div>
                    <label style="font-size:12px; font-weight:600; color:var(--text-muted);">Amount Paid (₱)</label>
                    <input type="number" id="amountPaid" placeholder="0.00" min="0" step="0.01" oninput="updateChange()">
                </div>
                <div style="text-align:right;">
                    <div style="font-size:12px; font-weight:600; color:var(--text-muted);">Change Due</div>
                    <div id="changeDisplay" style="font-size:18px; font-weight:700; color:var(--success);">₱0.00</div>
                </div>
            </div>

            <button class="btn btn-success" id="checkoutBtn" onclick="checkout()">Complete Sale</button>
        </div>
    </div>
</div>

<script>
let cart = [];
const csrfToken = <?= json_encode(csrf_token()) ?>;
function escapeHtml(value) {
    const span = document.createElement('span');
    span.textContent = value;
    return span.innerHTML;
}

// Live product search
document.getElementById("searchInput").addEventListener("input", function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll(".product-card").forEach(card => {
        card.style.display = card.dataset.name.includes(q) ? "block" : "none";
    });
});

// Keyboard-wedge barcode scanners typically send Enter after a code.
document.getElementById("searchInput").addEventListener("keydown", function(e) {
    if (e.key !== "Enter") return;
    e.preventDefault();
    const code = this.value.trim().toLowerCase();
    if (!code) return;
    const card = [...document.querySelectorAll(".product-card")].find(c => c.dataset.barcode.toLowerCase() === code || c.dataset.sku.toLowerCase() === code);
    if (card) { card.click(); this.value = ""; this.dispatchEvent(new Event("input")); }
    else alert("No exact barcode or SKU match.");
});
function addToCart(id, name, price, stock) {
    if (stock <= 0) return alert("This item is out of stock.");
    const existing = cart.find(i => i.id === id);
    if (existing) {
        if (existing.qty >= stock) return alert("Not enough stock available.");
        existing.qty++;
    } else {
        cart.push({ id, name, price, qty: 1, maxStock: stock });
    }
    renderCart();
}

function updateQty(index, val) {
    const qty = parseInt(val);
    if (isNaN(qty) || qty <= 0) {
        cart.splice(index, 1);
    } else if (qty > cart[index].maxStock) {
        alert("Exceeds available stock.");
        cart[index].qty = cart[index].maxStock;
    } else {
        cart[index].qty = qty;
    }
    renderCart();
}

function removeItem(index) {
    cart.splice(index, 1);
    renderCart();
}

function getTotals() {
    const subtotal = cart.reduce((sum, item) => sum + Math.round(item.price * 100) * item.qty, 0) / 100;
    const discount = Math.round((parseFloat(document.getElementById("discountInput").value) || 0) * 100) / 100;
    const total = Math.max(0, Math.round((subtotal - discount) * 100) / 100);
    return { subtotal, discount, total };
}

function renderCart() {
    const tbody = document.getElementById("cartBody");
    if (cart.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; color:var(--text-muted);">No items added yet.</td></tr>';
    } else {
        tbody.innerHTML = cart.map((item, idx) => `
            <tr>
                <td><strong>${escapeHtml(item.name)}</strong><br><small style="color:var(--text-muted);">₱${item.price.toFixed(2)}</small></td>
                <td><input type="number" value="${item.qty}" min="1" max="${item.maxStock}" onchange="updateQty(${idx}, this.value)" style="padding:6px;"></td>
                <td>₱${(item.price * item.qty).toFixed(2)}</td>
                <td><button onclick="removeItem(${idx})" style="background:none; border:none; color:var(--danger); cursor:pointer; font-weight:700;">&times;</button></td>
            </tr>
        `).join("");
    }

    const { subtotal, total } = getTotals();
    document.getElementById("subtotalDisplay").textContent = "₱" + subtotal.toFixed(2);
    document.getElementById("totalDisplay").textContent = "₱" + total.toFixed(2);
    updateChange();
}

function updateChange() {
    const { total } = getTotals();
    const paid = parseFloat(document.getElementById("amountPaid").value) || 0;
    const change = Math.max(0, paid - total);
    document.getElementById("changeDisplay").textContent = "₱" + change.toFixed(2);
}

function checkout() {
    if (cart.length === 0) return alert("Cart is empty.");
    const { subtotal, discount, total } = getTotals();
    const paid = parseFloat(document.getElementById("amountPaid").value) || 0;
    const paymentMethod = document.getElementById("paymentMethod").value;

    if (discount < 0 || discount > subtotal) return alert("Enter a valid discount.");
    if (paid < 0 || !Number.isFinite(paid)) return alert("Enter a valid payment.");
    if (paid < total) return alert("Amount paid is less than the total due.");

    const btn = document.getElementById("checkoutBtn");
    btn.disabled = true;
    btn.textContent = "Processing...";

    fetch("process_sale.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            csrf_token: csrfToken,
            items: cart,
            subtotal: subtotal,
            discount: discount,
            total_amount: total,
            amount_paid: paid,
            change_due: paid - total,
            payment_method: paymentMethod
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert("Sale completed! Receipt #: " + data.receipt_no);
            window.location.href = "receipt.php?id=" + encodeURIComponent(data.sale_id);
        } else {
            alert("Error: " + data.message);
            btn.disabled = false;
            btn.textContent = "Complete Sale";
        }
    })
    .catch(() => {
        alert("Unable to confirm the transaction. Check My Transactions before retrying.");
        btn.disabled = false;
        btn.textContent = "Complete Sale";
    });
}
</script>
</body>
</html>