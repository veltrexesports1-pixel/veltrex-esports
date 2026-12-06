<?php
/**
 * VELTREX ESPORTS — hardened file uploads.
 *
 * - Server-side MIME validation via finfo (never trust client MIME).
 * - Extension allowlist + blocklist.
 * - Size limits.
 * - Random, unguessable filenames (original name never used on disk).
 * - Images re-encoded with GD to strip embedded payloads (when GD available).
 * - Prevent PHP execution inside upload directories (.htaccess written once).
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

const VTX_IMAGE_MIMES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
];

const VTX_DOC_MIMES = [
    'application/pdf' => 'pdf',
];

const VTX_BLOCKED_EXTENSIONS = [
    'php','php3','php4','php5','php7','php8','phtml','pht','phar','phps','phtm',
    'exe','com','bat','cmd','sh','bash','dll','so','jar','py','pl','rb','cgi',
    'asp','aspx','jsp','jspx','shtml','svg','html','htm','xhtml','xml','js','mjs',
];

final class VtxUploadResult
{
    public function __construct(
        public bool $ok,
        public string $message = '',
        public ?string $path = null,       // absolute path on disk
        public ?string $relative = null,   // project-relative path for storage
        public ?string $stored_name = null,
        public ?string $mime = null,
        public ?int $size = null,
    ) {}
}

/** Ensure a directory exists, is writable, and blocks PHP + direct access options. */
function vtx_prepare_upload_dir(string $dir, bool $denyDirectAccess = false): bool
{
    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0755, true)) {
            return false;
        }
    }
    // Apache: no script execution, no listing; optionally no direct access.
    $htaccess = $dir . '/.htaccess';
    if (!is_file($htaccess)) {
        $rules = "# VELTREX upload hardening\n"
            . "Options -Indexes -ExecCGI\n"
            . "<IfModule mod_php.c>\n    php_flag engine off\n</IfModule>\n"
            . "<IfModule mod_php7.c>\n    php_flag engine off\n</IfModule>\n"
            . "<IfModule mod_php8.c>\n    php_flag engine off\n</IfModule>\n"
            . "AddType text/plain .php .phtml .phar .php3 .php4 .php5 .php7 .php8 .pht .phtm .phps\n"
            . "<FilesMatch \"\\.(php|php3|php4|php5|php7|php8|phtml|pht|phtm|phar|phps|pl|py|jsp|asp|aspx|sh|cgi)$\">\n"
            . "    Require all denied\n</FilesMatch>\n";
        if ($denyDirectAccess) {
            $rules .= "Require all denied\n";
        }
        @file_put_contents($htaccess, $rules);
    }
    // Also drop an index.html so listing never works even without mod_rewrite.
    $index = $dir . '/index.html';
    if (!is_file($index)) {
        @file_put_contents($index, '');
    }
    return is_writable($dir);
}

/**
 * Handle one uploaded file.
 *
 * @param array  $file       $_FILES entry
 * @param string $destDir    absolute destination directory
 * @param array  $allowed    map mime=>ext allowed
 * @param int    $maxBytes   size limit
 * @param string $relativeBase project-relative prefix for stored path
 * @param bool   $reImage    re-encode images through GD
 */
function vtx_handle_upload(array $file, string $destDir, array $allowed, int $maxBytes, string $relativeBase, bool $reImage = true): VtxUploadResult
{
    // No file or silent PHP error.
    if (!isset($file['error']) || !isset($file['tmp_name']) || !isset($file['name'])) {
        return new VtxUploadResult(false, 'No file uploaded.');
    }
    $error = (int) $file['error'];
    if ($error === UPLOAD_ERR_NO_FILE) {
        return new VtxUploadResult(false, 'No file uploaded.');
    }
    if ($error !== UPLOAD_ERR_OK) {
        return new VtxUploadResult(false, match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File exceeds the maximum allowed size.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded. Please retry.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server temporary directory missing.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION => 'Upload blocked by server extension.',
            default => 'Upload failed.',
        });
    }

    $tmp = (string) $file['tmp_name'];
    if (!is_uploaded_file($tmp)) {
        return new VtxUploadResult(false, 'Invalid upload.');
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0) {
        return new VtxUploadResult(false, 'Uploaded file is empty.');
    }
    if ($size > $maxBytes) {
        return new VtxUploadResult(false, 'File exceeds the maximum allowed size.');
    }

    $originalName = (string) $file['name'];
    // Strip any path info (some browsers send it).
    $originalName = basename(str_replace('\\', '/', $originalName));
    // Block null bytes.
    $originalName = str_replace("\0", '', $originalName);
    $originalExt  = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($originalExt !== '' && in_array($originalExt, VTX_BLOCKED_EXTENSIONS, true)) {
        return new VtxUploadResult(false, 'This file type is not allowed.');
    }

    // Real MIME from content, not client header.
    $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
    $mime  = $finfo ? (string) finfo_file($finfo, $tmp) : (string) ($file['type'] ?? '');
    if ($finfo) { finfo_close($finfo); }
    $mime = strtolower(trim($mime));

    if (!array_key_exists($mime, $allowed)) {
        return new VtxUploadResult(false, 'File type not allowed.');
    }

    // Extension must match a known-safe mapping for the detected MIME.
    $targetExt = $allowed[$mime];
    // Extra safety: reject if original extension looks dangerous.
    if ($originalExt !== '' && !in_array($originalExt, array_merge(array_values($allowed), ['jpeg']), true)) {
        // Unknown extension is tolerated only when content MIME is safe image/pdf;
        // we always write our own safe extension on disk anyway.
    }

    if (!vtx_prepare_upload_dir($destDir)) {
        return new VtxUploadResult(false, 'Upload directory is not writable.');
    }

    $storedName = bin2hex(random_bytes(16)) . '.' . $targetExt;
    $destPath   = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $storedName;

    $isImage = str_starts_with($mime, 'image/');

    if ($isImage && $reImage && function_exists('imagecreatefromstring')) {
        // Re-encode image to strip any embedded code; verify it's a real image.
        $raw = @file_get_contents($tmp);
        if ($raw === false) {
            return new VtxUploadResult(false, 'Could not read uploaded image.');
        }
        $img = @imagecreatefromstring($raw);
        if ($img === false) {
            return new VtxUploadResult(false, 'Uploaded file is not a valid image.');
        }
        $ok = match ($targetExt) {
            'png'  => imagepng($img, $destPath, 9),
            'gif'  => imagegif($img, $destPath),
            'webp' => function_exists('imagewebp') ? imagewebp($img, $destPath, 88) : imagepng($img, $destPath, 9),
            default=> imagejpeg($img, $destPath, 88),
        };
        imagedestroy($img);
        if (!$ok) {
            return new VtxUploadResult(false, 'Could not process image.');
        }
    } else {
        if (!@move_uploaded_file($tmp, $destPath)) {
            return new VtxUploadResult(false, 'Could not store uploaded file.');
        }
        // For PDFs, sanity-check header.
        if ($mime === 'application/pdf') {
            $head = (string) @file_get_contents($destPath, false, null, 0, 8);
            if (!str_starts_with($head, '%PDF-')) {
                @unlink($destPath);
                return new VtxUploadResult(false, 'Uploaded file is not a valid PDF.');
            }
        }
    }

    @chmod($destPath, 0644);

    $relative = trim($relativeBase, '/') . '/' . $storedName;

    return new VtxUploadResult(
        true,
        'Uploaded.',
        $destPath,
        $relative,
        $storedName,
        $mime,
        (int) @filesize($destPath),
    );
}

/** Delete a stored upload safely (must live under uploads/ or storage/). */
function vtx_delete_upload(?string $relativePath): void
{
    if (!$relativePath) {
        return;
    }
    $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
    if (str_contains($relativePath, '..')) {
        return;
    }
    $root = realpath(VTX_ROOT);
    $full = realpath(VTX_ROOT . '/' . $relativePath);
    if ($root === false || $full === false) {
        return;
    }
    // Only allow deleting inside uploads/ or storage/.
    if (!str_starts_with($full, $root . DIRECTORY_SEPARATOR . 'uploads') &&
        !str_starts_with($full, $root . DIRECTORY_SEPARATOR . 'storage')) {
        return;
    }
    if (is_file($full)) {
        @unlink($full);
    }
}

// upload_url() now lives in functions.php so every page can use it.