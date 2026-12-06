<?php
/**
 * VELTREX ADMIN — secure private file download (CV, portfolio, uploaded application files).
 * Requires authenticated admin + permission; blocks path traversal; only serves files under uploads/.
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

admin_require('applications.view');

$requested = (string)($_GET['f'] ?? '');
$requested = ltrim(str_replace('\\','/',$requested),'/');
if ($requested === '' || str_contains($requested,'..') || str_contains($requested,"\0")) { http_response_code(400); exit('Invalid path'); }

// Only allow files under uploads/applications (private docs) or uploads/gallery etc. block executables.
$root = realpath(VTX_ROOT . '/uploads');
$full = realpath(VTX_ROOT . '/' . $requested);
if ($root === false || $full === false || !str_starts_with($full, $root . DIRECTORY_SEPARATOR)) { http_response_code(403); exit('Forbidden'); }
if (!is_file($full)) { http_response_code(404); exit('Not found'); }

$ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
$blocked = ['php','php3','php4','php5','php7','php8','phtml','pht','phar','phps','exe','sh','bat','cmd','dll','js','html','htm','svg'];
if (in_array($ext, $blocked, true)) { http_response_code(403); exit('Forbidden'); }

$mime = 'application/octet-stream';
if (function_exists('finfo_open')) { $fi=finfo_open(FILEINFO_MIME_TYPE); $mime=(string)finfo_file($fi,$full); finfo_close($fi); }

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($full));
header('Content-Disposition: attachment; filename="' . header_safe(basename($full)) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, private');
readfile($full);
exit;
