<?php
/**
 * VELTREX — tiny asset minifier (no Node required).
 * Usage: php tools/minify.php
 * Produces *.min.css / *.min.js next to sources.
 */
declare(strict_types=1);

$root = dirname(__DIR__);

function minify_css(string $css): string
{
    // strip comments
    $css = preg_replace('!/\*.*?\*/!s', '', $css) ?? $css;
    // collapse whitespace
    $css = preg_replace('/\s+/', ' ', $css) ?? $css;
    // trim around tokens
    $css = preg_replace('/\s*([{}:;,>+~])\s*/', '$1', $css) ?? $css;
    $css = str_replace(';}', '}', $css);
    return trim($css);
}

function minify_js(string $js): string
{
    // Simple safe-ish minifier: strip block + line comments (not inside strings fully safe for our simple sources),
    // collapse blank lines. We keep it conservative.
    $out = [];
    $len = strlen($js);
    $i = 0; $buf = '';
    $inStr = null; $inLineComment = false; $inBlockComment = false; $prev = '';
    while ($i < $len) {
        $c = $js[$i]; $n = $i + 1 < $len ? $js[$i + 1] : '';
        if ($inLineComment) {
            if ($c === "\n") { $inLineComment = false; $buf .= "\n"; }
            $i++; continue;
        }
        if ($inBlockComment) {
            if ($c === '*' && $n === '/') { $inBlockComment = false; $i += 2; continue; }
            $i++; continue;
        }
        if ($inStr) {
            $buf .= $c;
            if ($c === '\\' && $n !== '') { $buf .= $n; $i += 2; continue; }
            if ($c === $inStr) { $inStr = null; }
            $i++; continue;
        }
        if ($c === '"' || $c === "'" || $c === '`') { $inStr = $c; $buf .= $c; $i++; continue; }
        if ($c === '/' && $n === '/') { $inLineComment = true; $i += 2; continue; }
        if ($c === '/' && $n === '*') { $inBlockComment = true; $i += 2; continue; }
        $buf .= $c; $i++;
    }
    // collapse 3+ newlines + trailing spaces
    $buf = preg_replace("/[ \t]+\n/", "\n", $buf) ?? $buf;
    $buf = preg_replace("/\n{2,}/", "\n", $buf) ?? $buf;
    return trim($buf);
}

$cssDir = $root . '/assets/css';
foreach (glob($cssDir . '/*.css') ?: [] as $file) {
    if (str_ends_with($file, '.min.css')) continue;
    $min = minify_css((string) file_get_contents($file));
    file_put_contents(substr($file, 0, -4) . '.min.css', $min);
    echo 'css  ' . basename($file) . ' -> ' . basename($file, '.css') . ".min.css\n";
}

$jsDir = $root . '/assets/js';
foreach (glob($jsDir . '/*.js') ?: [] as $file) {
    if (str_ends_with($file, '.min.js')) continue;
    $min = minify_js((string) file_get_contents($file));
    file_put_contents(substr($file, 0, -3) . '.min.js', $min);
    echo 'js   ' . basename($file) . ' -> ' . basename($file, '.js') . ".min.js\n";
}

echo "done\n";
