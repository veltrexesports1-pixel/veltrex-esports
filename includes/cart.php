<?php
/**
 * VELTREX STORE — server-side session cart.
 * Stores product id + size + color + quantity; price/stock re-validated server-side at checkout.
 */
declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

const CART_SESSION_KEY = '_vtx_cart';

function cart_get(): array
{
    vtx_session_start();
    $cart = $_SESSION[CART_SESSION_KEY] ?? [];
    return is_array($cart) ? array_values($cart) : [];
}

function cart_save(array $cart): void
{
    vtx_session_start();
    $_SESSION[CART_SESSION_KEY] = array_values($cart);
}

function cart_clear(): void
{
    vtx_session_start();
    $_SESSION[CART_SESSION_KEY] = [];
}

function cart_key(int $productId, string $size, string $color): string
{
    return $productId . '|' . strtolower(trim($size)) . '|' . strtolower(trim($color));
}

function cart_add(int $productId, string $size, string $color, int $quantity): bool
{
    // validate product exists & active
    $product = null;
    try { $product = VeltrexDatabase::fetch("SELECT * FROM products WHERE id = ? AND status NOT IN ('archived','draft') LIMIT 1", [$productId]); }
    catch (Throwable $e) { return false; }
    if (!$product) return false;

    $quantity = max(1, $quantity);
    $key = cart_key($productId, $size, $color);
    $cart = cart_get();

    foreach ($cart as &$line) {
        if (($line['key'] ?? '') === $key) {
            $line['quantity'] = (int)$line['quantity'] + $quantity;
            cart_save($cart);
            return true;
        }
    }
    unset($line);

    $cart[] = ['key' => $key, 'product_id' => $productId, 'size' => trim($size), 'color' => trim($color), 'quantity' => $quantity];
    cart_save($cart);
    return true;
}

function cart_update(string $key, int $quantity): void
{
    $cart = cart_get();
    foreach ($cart as &$line) {
        if (($line['key'] ?? '') === $key) {
            if ($quantity <= 0) { $line['__remove'] = true; }
            else { $line['quantity'] = $quantity; }
        }
    }
    unset($line);
    $cart = array_values(array_filter($cart, fn($l) => empty($l['__remove'])));
    cart_save($cart);
}

function cart_remove(string $key): void
{
    $cart = cart_get();
    $cart = array_values(array_filter($cart, fn($l) => ($l['key'] ?? '') !== $key));
    cart_save($cart);
}

function cart_count(): int
{
    $n = 0;
    foreach (cart_get() as $line) { $n += (int)($line['quantity'] ?? 0); }
    return $n;
}

/** Hydrate cart lines with fresh product data + prices. */
function cart_lines(): array
{
    $lines = [];
    foreach (cart_get() as $line) {
        $pid = (int)$line['product_id'];
        try { $product = VeltrexDatabase::fetch("SELECT * FROM products WHERE id = ? AND status NOT IN ('archived','draft') LIMIT 1", [$pid]); }
        catch (Throwable $e) { $product = null; }
        if (!$product) { continue; }

        $unit = (float)$product['price'];
        if ($product['discount_price'] !== null && (float)$product['discount_price'] > 0 && (float)$product['discount_price'] < $unit) {
            $unit = (float)$product['discount_price'];
        }
        $qty = max(1, (int)$line['quantity']);
        $image = null;
        try { $image = VeltrexDatabase::scalar("SELECT image FROM product_images WHERE product_id = ? ORDER BY kind='front' DESC, sort_order LIMIT 1", [$pid]); } catch (Throwable $e) {}

        $lines[] = [
            'key'         => $line['key'],
            'product_id'  => $pid,
            'product'     => $product,
            'name'        => $product['name'],
            'slug'        => $product['slug'],
            'sku'         => $product['sku'],
            'size'        => (string)$line['size'],
            'color'       => (string)$line['color'],
            'quantity'    => $qty,
            'unit_price'  => $unit,
            'total'       => $unit * $qty,
            'image'       => $image ? upload_url($image) : logo_url(128),
            'currency'    => $product['currency'] ?? 'USD',
        ];
    }
    return $lines;
}

function cart_totals(array $lines, float $shipping = 0.0): array
{
    $subtotal = 0.0;
    foreach ($lines as $l) { $subtotal += (float)$l['total']; }
    return ['subtotal' => $subtotal, 'shipping' => $shipping, 'total' => $subtotal + $shipping];
}

function cart_currency(array $lines): string
{
    return $lines[0]['currency'] ?? (setting('currency', 'USD') ?? 'USD');
}
