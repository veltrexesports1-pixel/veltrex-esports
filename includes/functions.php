<?php
/**
 * VELTREX ESPORTS — shared helpers: escaping, slugs, i18n, settings,
 * pagination, flash rendering, SEO, rate limiting, JSON-LD.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/session.php';

// ---------------------------------------------------------------------
// Output escaping (XSS protection)
// ---------------------------------------------------------------------
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escape for use inside a JS string within HTML attribute. */
function e_js(mixed $value): string
{
    return htmlspecialchars(json_encode((string) $value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
}

/** Safe URL: only allow http/https/mailto/tel/relative, no javascript:. */
function safe_url(?string $url): string
{
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    // Block dangerous schemes.
    if (preg_match('#^\s*(javascript|data|vbscript|file)\s*:#i', $url)) {
        return '';
    }
    return $url;
}

function redirect(string $location, int $status = 302): never
{
    if (!headers_sent()) {
        header('Location: ' . $location, true, $status);
    }
    exit;
}

function slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    // Transliterate accents when iconv available.
    $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
    if (is_string($ascii) && $ascii !== '') {
        $text = mb_strtolower($ascii);
    }
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? $text;
    $text = trim($text, '-');
    return $text === '' ? 'item' : $text;
}

/** Generate a unique slug for a table. */
function unique_slug(string $table, string $column, string $base, ?int $ignoreId = null): string
{
    $table  = preg_replace('/[^a-z0-9_]/', '', $table) ?? '';
    $column = preg_replace('/[^a-z0-9_]/', '', $column) ?? 'slug';
    $base   = slugify($base);
    $slug   = $base;
    $i      = 2;
    while (true) {
        $sql    = "SELECT id FROM `{$table}` WHERE `{$column}` = ?" . ($ignoreId ? ' AND id <> ?' : '') . ' LIMIT 1';
        $params = $ignoreId ? [$slug, $ignoreId] : [$slug];
        try {
            $exists = VeltrexDatabase::fetch($sql, $params);
        } catch (Throwable $e) {
            return $slug;
        }
        if (!$exists) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
    }
}

// ---------------------------------------------------------------------
// i18n — structure ready for French (fr) and Arabic (ar).
// ---------------------------------------------------------------------
const VTX_LOCALES = ['en', 'fr', 'ar'];

function vtx_locale(): string
{
    vtx_session_start();
    if (isset($_GET['lang']) && in_array($_GET['lang'], VTX_LOCALES, true)) {
        $_SESSION['locale'] = $_GET['lang'];
    }
    $locale = $_SESSION['locale'] ?? vtx_config('app.locale', 'en');
    return in_array($locale, VTX_LOCALES, true) ? $locale : 'en';
}

function vtx_is_rtl(): bool
{
    return vtx_locale() === 'ar';
}

/** Translate a UI string key. Falls back to English, then to the key. */
function __(string $key, array $replace = []): string
{
    static $cache = [];
    $locale = vtx_locale();
    if (!isset($cache[$locale])) {
        $file = VTX_ROOT . '/lang/' . $locale . '.php';
        $cache[$locale] = is_file($file) ? (require $file) : [];
        if (!is_array($cache[$locale])) {
            $cache[$locale] = [];
        }
    }
    $strings = $cache[$locale];
    $value   = $strings[$key] ?? null;
    if ($value === null && $locale !== 'en') {
        static $en = null;
        if ($en === null) {
            $enFile = VTX_ROOT . '/lang/en.php';
            $en     = is_file($enFile) ? (require $enFile) : [];
            if (!is_array($en)) { $en = []; }
        }
        $value = $en[$key] ?? null;
    }
    $value = $value ?? $key;
    foreach ($replace as $k => $v) {
        $value = str_replace(':' . $k, (string) $v, $value);
    }
    return $value;
}

// ---------------------------------------------------------------------
// Site settings (key/value in site_settings table)
// ---------------------------------------------------------------------
function setting(string $key, ?string $default = null): ?string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $rows = VeltrexDatabase::fetchAll('SELECT `key`, `value` FROM site_settings');
            foreach ($rows as $row) {
                $cache[(string) $row['key']] = $row['value'];
            }
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return array_key_exists($key, $cache) ? (string) $cache[$key] : $default;
}

function setting_bool(string $key, bool $default = false): bool
{
    $v = setting($key);
    if ($v === null) {
        return $default;
    }
    return filter_var($v, FILTER_VALIDATE_BOOL);
}

// ---------------------------------------------------------------------
// Pagination
// ---------------------------------------------------------------------
function paginate(int $total, int $perPage, int $current, string $baseUrl): array
{
    $perPage   = max(1, $perPage);
    $totalPages= max(1, (int) ceil($total / $perPage));
    $current   = max(1, min($current, $totalPages));
    $offset    = ($current - 1) * $perPage;
    return [
        'total'      => $total,
        'per_page'   => $perPage,
        'current'    => $current,
        'pages'      => $totalPages,
        'offset'     => $offset,
        'has_prev'   => $current > 1,
        'has_next'   => $current < $totalPages,
        'prev_url'   => paginate_url($baseUrl, max(1, $current - 1)),
        'next_url'   => paginate_url($baseUrl, min($totalPages, $current + 1)),
    ];
}

function paginate_url(string $baseUrl, int $page): string
{
    $sep = str_contains($baseUrl, '?') ? '&' : '?';
    return $baseUrl . $sep . 'page=' . $page;
}

function render_pagination(array $pg): string
{
    if ($pg['pages'] <= 1) {
        return '';
    }
    $html = '<nav class="pagination" aria-label="Pagination">';
    if ($pg['has_prev']) {
        $html .= '<a class="page-link" href="' . e($pg['prev_url']) . '" rel="prev">&larr; Previous</a>';
    } else {
        $html .= '<span class="page-link disabled">&larr; Previous</span>';
    }
    $html .= '<span class="page-status">Page ' . $pg['current'] . ' of ' . $pg['pages'] . '</span>';
    if ($pg['has_next']) {
        $html .= '<a class="page-link" href="' . e($pg['next_url']) . '" rel="next">Next &rarr;</a>';
    } else {
        $html .= '<span class="page-link disabled">Next &rarr;</span>';
    }
    $html .= '</nav>';
    return $html;
}

// ---------------------------------------------------------------------
// Flash messages
// ---------------------------------------------------------------------
function render_flash(): string
{
    $items = flash_pull();
    if (!$items) {
        return '';
    }
    $html = '<div class="flash-stack" role="status" aria-live="polite">';
    foreach ($items as $item) {
        $type = in_array($item['type'], ['success', 'error', 'warning', 'info'], true) ? $item['type'] : 'info';
        $html .= '<div class="flash flash-' . $type . '">' . e((string) $item['message']) . '</div>';
    }
    $html .= '</div>';
    return $html;
}

// ---------------------------------------------------------------------
// Rate limiting (DB-backed, works across processes; safe if table missing)
// ---------------------------------------------------------------------
function rate_limit_check(string $bucket, int $maxAttempts, int $windowSeconds): bool
{
    try {
        $now    = time();
        $windowStart = $now - $windowSeconds;
        // Prune old entries occasionally.
        VeltrexDatabase::query('DELETE FROM rate_limits WHERE window_start < ?', [$windowStart]);
        $row = VeltrexDatabase::fetch('SELECT id, hits, window_start FROM rate_limits WHERE bucket = ? ORDER BY id DESC LIMIT 1', [$bucket]);
        if (!$row) {
            VeltrexDatabase::insert('INSERT INTO rate_limits (bucket, hits, window_start) VALUES (?, 1, ?)', [$bucket, $now]);
            return true;
        }
        if ((int) $row['window_start'] < $windowStart) {
            VeltrexDatabase::query('UPDATE rate_limits SET hits = 1, window_start = ? WHERE id = ?', [$now, $row['id']]);
            return true;
        }
        $hits = (int) $row['hits'] + 1;
        VeltrexDatabase::query('UPDATE rate_limits SET hits = ? WHERE id = ?', [$hits, $row['id']]);
        return $hits <= $maxAttempts;
    } catch (Throwable $e) {
        // Fail open for forms if the table doesn't exist yet, never hard-lock users.
        return true;
    }
}

// ---------------------------------------------------------------------
// Input helpers
// ---------------------------------------------------------------------
function input_string(array $source, string $key, int $maxLength = 1000): string
{
    $v = $source[$key] ?? '';
    if (!is_string($v) && !is_numeric($v)) {
        return '';
    }
    $v = trim((string) $v);
    if (mb_strlen($v) > $maxLength) {
        $v = mb_substr($v, 0, $maxLength);
    }
    return $v;
}

function input_email(array $source, string $key): string
{
    $v = input_string($source, $key, 254);
    return filter_var($v, FILTER_VALIDATE_EMAIL) ? $v : '';
}

function input_int(array $source, string $key, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX): ?int
{
    $v = $source[$key] ?? null;
    if ($v === null || $v === '' || !is_numeric($v)) {
        return null;
    }
    $i = (int) $v;
    return max($min, min($max, $i));
}

function input_url(array $source, string $key): string
{
    $v = safe_url(input_string($source, $key, 500));
    if ($v === '') {
        return '';
    }
    if (filter_var($v, FILTER_VALIDATE_URL)) {
        return $v;
    }
    // Allow scheme-relative profiles like instagram handles? No — require full URL.
    return '';
}

/** Strip control chars / header injection from header values. */
function header_safe(string $value): string
{
    return trim(str_replace(["\r", "\n", "\0"], '', $value));
}

// ---------------------------------------------------------------------
// SEO helpers
// ---------------------------------------------------------------------
function vtx_meta_title(string $pageTitle): string
{
    $site = setting('site_name', 'VELTREX ESPORTS') ?? 'VELTREX ESPORTS';
    $pageTitle = trim($pageTitle);
    return $pageTitle === '' ? $site : $pageTitle . ' — ' . $site;
}

function json_ld(array $data): string
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    return '<script type="application/ld+json">' . ($json === false ? '{}' : $json) . '</script>';
}

// ---------------------------------------------------------------------
// Assets
// ---------------------------------------------------------------------
function asset(string $path): string
{
    $rel = ltrim($path, '/');
    $full = VTX_ROOT . '/' . $rel;
    $version = is_file($full) ? (string) filemtime($full) : '1';
    return vtx_base_path() . '/' . $rel . '?v=' . $version;
}

/** Logo URL: prefer resized asset, always fall back to preserved original. */
function logo_url(int $size = 0): string
{
    if ($size > 0) {
        $candidate = VTX_ROOT . '/assets/images/logo-' . $size . '.png';
        if (is_file($candidate)) {
            return asset('assets/images/logo-' . $size . '.png');
        }
    }
    if (is_file(VTX_ROOT . '/public/logo.png')) {
        return asset('public/logo.png');
    }
    if (is_file(VTX_ROOT . '/assets/images/logo.png')) {
        return asset('assets/images/logo.png');
    }
    return vtx_base_path() . '/public/logo.png';
}

// ---------------------------------------------------------------------
// Misc
// ---------------------------------------------------------------------
function human_date(?string $datetime, string $format = 'M j, Y'): string
{
    if (!$datetime) {
        return '';
    }
    try {
        return (new DateTimeImmutable($datetime))->format($format);
    } catch (Throwable $e) {
        return e($datetime);
    }
}

function truncate(string $text, int $length = 120): string
{
    $text = trim(strip_tags($text));
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $length - 1)) . '…';
}

function old(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $_SESSION['_old'][$key] ?? $default;
    return is_string($value) ? $value : $default;
}

function remember_old(array $data): void
{
    vtx_session_start();
    $_SESSION['_old'] = $data;
}

function clear_old(): void
{
    vtx_session_start();
    unset($_SESSION['_old']);
}

/** Current full URL for canonical/og tags. */
function current_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $scheme = $https ? 'https' : 'http';
    $host   = header_safe($_SERVER['HTTP_HOST'] ?? 'localhost');
    $uri    = $_SERVER['REQUEST_URI'] ?? '/';
    return $scheme . '://' . $host . $uri;
}

function format_money(float $amount, string $currency = 'USD'): string
{
    $symbol = match (strtoupper($currency)) {
        'USD' => '$', 'EUR' => "\xE2\x82\xAC", 'GBP' => "\xC2\xA3", 'XAF' => 'FCFA', 'XOF' => 'FCFA',
        default => strtoupper($currency) . ' ',
    };
    return $symbol . number_format($amount, 2);
}

/** Public URL for a stored upload. */
function upload_url(?string $relativePath): string
{
    if (!$relativePath) {
        return '';
    }
    $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
    if (str_contains($relativePath, '..')) {
        return '';
    }
    return vtx_base_path() . '/' . $relativePath;
}

/** Resolve display image URL for an order line: snapshot, then current product image, then logo. */
function order_item_image_url(array $item): string
{
    if (!empty($item['product_image'])) { return upload_url((string) $item['product_image']); }
    if (!empty($item['product_id'])) {
        try {
            $img = VeltrexDatabase::scalar("SELECT image FROM product_images WHERE product_id = ? ORDER BY kind='front' DESC, sort_order, id LIMIT 1", [(int) $item['product_id']]);
            if (is_string($img) && $img !== '') { return upload_url($img); }
        } catch (Throwable $e) { /* ignore */ }
    }
    return logo_url(128);
}
