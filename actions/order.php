<?php
/**
 * VELTREX STORE — order placement.
 * Server-side re-validation of prices + stock; transaction; inventory decrement;
 * order + order_items; customer upsert; emails. Never trust client prices.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/cart.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/notifications.php';

$base = vtx_base_path();
$back = $base . '/store/checkout.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect($back); }
csrf_verify();

$ip = vtx_client_ip();
if (!rate_limit_check('order:' . $ip, 12, 600)) {
    flash('error', 'Too many orders. Please wait a moment and try again.'); redirect($back);
}

// ---- Customer input validation ----
$fullName = input_string($_POST, 'full_name', 150);
$email    = input_email($_POST, 'email');
$phone    = input_string($_POST, 'phone', 50);
$city     = input_string($_POST, 'city', 120);
$address  = input_string($_POST, 'address', 300);
$postal   = input_string($_POST, 'postal_code', 30);
$country  = input_string($_POST, 'country', 100);
$notes    = input_string($_POST, 'notes', 1000);
$payment  = (string)($_POST['payment_method'] ?? 'Cash on Delivery');
if (!in_array($payment, ['Cash on Delivery', 'Bank Transfer'], true)) { $payment = 'Cash on Delivery'; }

$errors = [];
if ($fullName === '') { $errors[] = 'Full name is required.'; }
if ($email === '')    { $errors[] = 'A valid email is required.'; }
if ($phone === '')    { $errors[] = 'Phone is required.'; }
if ($city === '')     { $errors[] = 'City is required.'; }
if ($address === '')  { $errors[] = 'Address is required.'; }
if ($postal === '')   { $errors[] = 'Postal code is required.'; }

// ---- Build server-trusted line items from cart + DB ----
$lines = cart_lines();
if (!$lines) { flash('error', 'Your cart is empty.'); redirect($base . '/store/cart.php'); }

$shipping = (float)(setting('shipping_fee', '0') ?? '0');
$currency = cart_currency($lines);

if ($errors) { foreach ($errors as $e2) flash('error', $e2); remember_old($_POST); redirect($back); }

// ---- Stock validation (server-side) ----
$db = db();
$items = [];
foreach ($lines as $l) {
    $p = VeltrexDatabase::fetch('SELECT * FROM products WHERE id = ? AND status NOT IN (\'archived\',\'draft\') LIMIT 1', [$l['product_id']]);
    if (!$p) { flash('error', 'A product in your cart is no longer available.'); redirect($base . '/store/cart.php'); }

    $available = (int)$p['stock_quantity'];
    // per-size / per-color stock if defined
    $sizeStock = null; $colorStock = null;
    if ($l['size'] !== '') { $sizeStock = VeltrexDatabase::scalar('SELECT stock FROM product_sizes WHERE product_id=? AND size=?', [$l['product_id'], $l['size']]); }
    if ($l['color'] !== '') { $colorStock = VeltrexDatabase::scalar('SELECT stock FROM product_colors WHERE product_id=? AND color=?', [$l['product_id'], $l['color']]); }

    // product-level stock check (variant stock is informational; overall stock must cover order)
    if ($available < (int)$l['quantity']) {
        flash('error', 'Insufficient stock for ' . $p['name'] . '. Available: ' . $available . '.');
        redirect($base . '/store/cart.php');
    }

    $unit = (float)$p['price'];
    if ($p['discount_price'] !== null && (float)$p['discount_price'] > 0 && (float)$p['discount_price'] < $unit) { $unit = (float)$p['discount_price']; }

    $productImage = null;
    try { $productImage = VeltrexDatabase::scalar("SELECT image FROM product_images WHERE product_id = ? ORDER BY kind='front' DESC, sort_order, id LIMIT 1", [(int)$p['id']]); } catch (Throwable $e) {}

    $items[] = [
        'product_id' => (int)$p['id'], 'product_name' => $p['name'], 'product_sku' => $p['sku'],
        'product_image' => is_string($productImage) ? $productImage : null,
        'size' => $l['size'], 'color' => $l['color'], 'quantity' => (int)$l['quantity'],
        'unit_price' => $unit, 'total_price' => $unit * (int)$l['quantity'],
    ];
}

$subtotal = 0.0; foreach ($items as $it) { $subtotal += $it['total_price']; }
$total = $subtotal + $shipping;

// ---- Order number ----
$orderNumber = 'VTX-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

$order = null;
try {
    $db->beginTransaction();

    // customer upsert
    $customerId = null;
    $existing = VeltrexDatabase::fetch('SELECT id FROM customers WHERE email = ? LIMIT 1', [$email]);
    if ($existing) {
        $customerId = (int)$existing['id'];
        VeltrexDatabase::query('UPDATE customers SET full_name=?, phone=?, city=?, address=?, postal_code=?, country=?, updated_at=NOW() WHERE id=?',
            [$fullName, $phone, $city, $address, $postal, $country ?: null, $customerId]);
    } else {
        $customerId = (int)VeltrexDatabase::insert(
            'INSERT INTO customers (full_name, email, phone, city, address, postal_code, country, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
            [$fullName, $email, $phone, $city, $address, $postal, $country ?: null]);
    }

    $orderId = (int)VeltrexDatabase::insert(
        'INSERT INTO orders (order_number, customer_id, full_name, email, phone, city, address, postal_code, country, payment_method, status, subtotal, shipping, total, currency, notes, bank_details, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'Pending\', ?, ?, ?, ?, ?, ?, NOW())',
        [
            $orderNumber, $customerId, $fullName, $email, $phone, $city, $address, $postal, $country ?: null,
            $payment, number_format($subtotal, 2, '.', ''), number_format($shipping, 2, '.', ''), number_format($total, 2, '.', ''),
            $currency, $notes ?: null, $payment === 'Bank Transfer' ? (setting('bank_transfer_details', '') ?? '') : null,
        ]);

    foreach ($items as $it) {
        VeltrexDatabase::insert(
            'INSERT INTO order_items (order_id, product_id, product_name, product_sku, product_image, size, color, quantity, unit_price, total_price, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [$orderId, $it['product_id'], $it['product_name'], $it['product_sku'], $it['product_image'] ?? null, $it['size'] ?: null, $it['color'] ?: null, $it['quantity'], $it['unit_price'], $it['total_price']]);

        // decrement product stock
        VeltrexDatabase::query('UPDATE products SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE id = ?', [$it['quantity'], $it['product_id']]);
        // mark out_of_stock if zero
        VeltrexDatabase::query("UPDATE products SET status = CASE WHEN stock_quantity < 1 AND status='active' THEN 'out_of_stock' ELSE status END WHERE id = ?", [$it['product_id']]);
        // per-variant stock decrement
        if ($it['size'] !== '') { VeltrexDatabase::query('UPDATE product_sizes SET stock = GREATEST(0, stock - ?) WHERE product_id=? AND size=?', [$it['quantity'], $it['product_id'], $it['size']]); }
        if ($it['color'] !== '') { VeltrexDatabase::query('UPDATE product_colors SET stock = GREATEST(0, stock - ?) WHERE product_id=? AND color=?', [$it['quantity'], $it['product_id'], $it['color']]); }
        // inventory ledger
        VeltrexDatabase::query(
            'INSERT INTO inventory (product_id, size, color, quantity, updated_at, created_at) VALUES (?, ?, ?, ?, NOW(), NOW())
             ON DUPLICATE KEY UPDATE quantity = GREATEST(0, quantity - VALUES(quantity)), updated_at = NOW()',
            [$it['product_id'], $it['size'] ?: null, $it['color'] ?: null, $it['quantity']]);
    }

    // customer aggregates
    VeltrexDatabase::query('UPDATE customers SET total_orders = total_orders + 1, total_spent = total_spent + ? WHERE id = ?', [$total, $customerId]);

    $db->commit();
} catch (Throwable $e) {
    VeltrexDatabase::rollBack();
    error_log('[VELTREX order] ' . $e->getMessage());
    flash('error', 'We could not place your order. Please try again.');
    redirect($back);
}

$order = VeltrexDatabase::fetch('SELECT * FROM orders WHERE order_number = ? LIMIT 1', [$orderNumber]);
$orderItems = VeltrexDatabase::fetchAll('SELECT * FROM order_items WHERE order_id = ?', [(int)$order['id']]);

// ---- Emails (failure-safe; order already committed) ----
notify_order_new_admin($order, $orderItems);
notify_order_confirmation_customer($order, $orderItems);

cart_clear();
vtx_session_start();
$_SESSION['last_order_number'] = $orderNumber;

redirect($base . '/store/success.php?order=' . urlencode($orderNumber));
