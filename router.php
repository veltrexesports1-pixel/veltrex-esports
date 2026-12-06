<?php
/**
 * PHP built-in server router for local testing: `php -S 127.0.0.1:8000 router.php`.
 * Emulates .htaccess hardening; serves existing files; routes unknown to 404.php.
 */
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$root = __DIR__;

// Block sensitive paths
if (preg_match('#(^|/)(\.env|config\.local\.php|\.git)(/|$)#', $path)) { http_response_code(403); return true; }
if (preg_match('#^/(storage|includes|database|tools|vendor)/#', $path)) { http_response_code(403); return true; }
if (preg_match('#^/uploads/applications/#', $path)) { http_response_code(403); return true; }
if (preg_match('#^/uploads/.*\.(php|phtml|phar|phps)$#i', $path)) { http_response_code(403); return true; }

// Serve existing static file
$file = $root . $path;
if ($path !== '/' && is_file($file)) { return false; }

// Directory -> its index.php (matches Apache DirectoryIndex)
if ($path !== '/' && is_dir($file)) {
    $dirIndex = rtrim($file, '/') . '/index.php';
    if (is_file($dirIndex)) { require $dirIndex; return true; }
}

// SEO-friendly rewrites
if (preg_match('#^/team/([a-zA-Z0-9\-]+)/?$#', $path, $m)) { $_GET['slug']=$m[1]; $_REQUEST['slug']=$m[1]; require $root.'/team.php'; return true; }
if (preg_match('#^/player/([a-zA-Z0-9\-]+)/?$#', $path, $m)) { $_GET['slug']=$m[1]; require $root.'/player.php'; return true; }
if (preg_match('#^/creator/([a-zA-Z0-9\-]+)/?$#', $path, $m)) { $_GET['slug']=$m[1]; require $root.'/creator.php'; return true; }

if ($path === '/' ) { require $root.'/index.php'; return true; }

http_response_code(404);
require $root.'/404.php';
return true;
