<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/authorize.php';
require_once __DIR__ . '/validation.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') access_denied('Method not allowed.', 405, true);
authorize(['admin', 'manager', 'cashier'], true);
$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data) || !csrf_valid($data['csrf_token'] ?? null)) access_denied('Session expired. Refresh and try again.', 403, true);
$inTransaction = false;
try {
    if (empty($data['items']) || !is_array($data['items']) || count($data['items']) > 500) throw new InvalidArgumentException('Invalid or empty cart.');
    // Merge repeated product IDs before checking stock.
    $quantities = [];
    $expectedPrices = [];
    foreach ($data['items'] as $item) {
        if (!is_array($item)) throw new InvalidArgumentException('Invalid cart item.');
        $id = positive_int($item['id'] ?? null);
        $qty = positive_int($item['qty'] ?? null);
        $expectedPrice = money_cents($item['price'] ?? null);
        if (isset($expectedPrices[$id]) && $expectedPrices[$id] !== $expectedPrice) throw new InvalidArgumentException('Cart prices are inconsistent. Refresh the catalog.');
        $expectedPrices[$id] = $expectedPrice;
        $quantities[$id] = positive_int(($quantities[$id] ?? 0) + $qty);
    }
    ksort($quantities, SORT_NUMERIC);
    $discountCents = money_cents($data['discount'] ?? 0);
    $paidCents = money_cents($data['amount_paid'] ?? 0);
    $method = $data['payment_method'] ?? 'Cash';
    if (!in_array($method, ['Cash', 'GCash', 'Card'], true)) throw new InvalidArgumentException('Invalid payment method.');
    $cashier = (int)$_SESSION['user_id'];
    $conn->begin_transaction();
    $inTransaction = true;
    $subtotalCents = 0;
    $items = [];
    $check = $conn->prepare('SELECT name, sku, selling_price, stock_qty FROM products WHERE id = ? FOR UPDATE');
    foreach ($quantities as $id => $qty) {
        $check->bind_param('i', $id);
        $check->execute();
        $product = $check->get_result()->fetch_assoc();
        if (!$product) throw new InvalidArgumentException('Product no longer exists. Refresh the catalog.');
        if ((int)$product['stock_qty'] < $qty) throw new InvalidArgumentException('Insufficient stock for ' . $product['name']);
        $unitCents = money_cents($product['selling_price']);
        if ($unitCents !== $expectedPrices[$id]) throw new InvalidArgumentException('Product price changed. Refresh the catalog before checkout.');
        if ($unitCents > intdiv(999999999999, $qty)) throw new InvalidArgumentException('Sale amount exceeds limit.');
        $lineCents = $unitCents * $qty;
        $subtotalCents += $lineCents;
        if ($subtotalCents > 999999999999) throw new InvalidArgumentException('Sale amount exceeds limit.');
        $items[] = [$id, $qty, $unitCents / 100, $lineCents / 100, $product['name'], $product['sku']];
    }
    $check->close();
    if ($discountCents > $subtotalCents) throw new InvalidArgumentException('Discount cannot exceed the subtotal.');
    $totalCents = $subtotalCents - $discountCents;
    if ($paidCents < $totalCents) throw new InvalidArgumentException('Insufficient payment amount.');
    $subtotal = $subtotalCents / 100;
    $discount = $discountCents / 100;
    $total = $totalCents / 100;
    $paid = $paidCents / 100;
    $change = ($paidCents - $totalCents) / 100;
    $receipt = 'RCPT-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(4)));
    $sale = $conn->prepare('INSERT INTO sales (receipt_no, cashier_id, subtotal, discount, total_amount, amount_paid, change_due, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $sale->bind_param('siddddds', $receipt, $cashier, $subtotal, $discount, $total, $paid, $change, $method);
    $sale->execute();
    $saleId = $conn->insert_id;
    $sale->close();
    $detail = $conn->prepare('INSERT INTO sale_items (sale_id, product_id, qty, unit_price, line_total, product_name, product_sku) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stock = $conn->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE id = ? AND stock_qty >= ?');
    $log = $conn->prepare("INSERT INTO stock_logs (product_id, user_id, change_qty, type, reason) VALUES (?, ?, ?, 'sale', ?)");
    foreach ($items as [$id, $qty, $unit, $line, $name, $sku]) {
        $detail->bind_param('iiiddss', $saleId, $id, $qty, $unit, $line, $name, $sku);
        $detail->execute();
        $stock->bind_param('iii', $qty, $id, $qty);
        $stock->execute();
        if ($stock->affected_rows !== 1) throw new RuntimeException('Stock update failed.');
        $negative = -$qty;
        $reason = 'Sale #' . $receipt;
        $log->bind_param('iiis', $id, $cashier, $negative, $reason);
        $log->execute();
    }
    $conn->commit();
    $inTransaction = false;
    echo json_encode(['success' => true, 'receipt_no' => $receipt, 'change' => $change, 'sale_id' => $saleId]);
} catch (Throwable $e) {
    if ($inTransaction) $conn->rollback();
    if ($e instanceof InvalidArgumentException) {
        http_response_code(400);
        $message = $e->getMessage();
    } else {
        error_log($e->getMessage());
        http_response_code(500);
        $message = 'Sale could not be saved. No stock or sales changes were committed.';
    }
    echo json_encode(['success' => false, 'message' => $message]);
}
