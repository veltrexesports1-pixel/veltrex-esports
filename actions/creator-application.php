<?php
/**
 * VELTREX — Creator application handler.
 * Saves to MySQL, unique reference, emails admin + applicant. Data safe regardless of email.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/uploads.php';
require_once dirname(__DIR__) . '/includes/notifications.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

$base = vtx_base_path();
$back = $base . '/creators.php#apply';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect($back); }
csrf_verify();

if (input_string($_POST, 'website', 200) !== '') { redirect($back); } // honeypot

// Rate limiting
$ip = vtx_client_ip();
if (!rate_limit_check('creator-app:' . $ip, (int) vtx_config('security.form_rate_limit', 10), (int) vtx_config('security.form_rate_window', 300))) {
    flash('error', 'Too many submissions. Please wait and try again.'); remember_old($_POST); redirect($back);
}

$fullName     = input_string($_POST, 'full_name', 150);
$gamingName   = input_string($_POST, 'gaming_name', 100);
$email        = input_email($_POST, 'email');
$discord      = input_string($_POST, 'discord_username', 100);
$age          = input_int($_POST, 'age', 13, 99);
$country      = input_string($_POST, 'country', 100);
$mainGame     = input_string($_POST, 'main_game', 120);
$mainPlatform = input_string($_POST, 'main_platform', 60);
$platforms    = isset($_POST['content_platforms']) && is_array($_POST['content_platforms']) ? array_values(array_filter(array_map(fn($v)=>substr(trim((string)$v),0,60), $_POST['content_platforms']))) : [];
$socialLinks  = input_string($_POST, 'social_links', 2000);
$followers    = max(0, input_int($_POST, 'followers', 0) ?? 0);
$avgViews     = max(0, input_int($_POST, 'average_views', 0) ?? 0);
$experience   = input_string($_POST, 'content_experience', 3000);
$whyJoin      = input_string($_POST, 'why_join', 3000);
$portfolioUrl = input_url($_POST, 'portfolio_url');
$terms        = !empty($_POST['terms_accepted']);

$errors = [];
if ($fullName === '')   { $errors[] = 'Full name is required.'; }
if ($gamingName === '') { $errors[] = 'Gaming name is required.'; }
if ($email === '')      { $errors[] = 'A valid email is required.'; }
if ($age === null)      { $errors[] = 'Age is required.'; }
if ($country === '')    { $errors[] = 'Country is required.'; }
if ($mainGame === '')   { $errors[] = 'Main game is required.'; }
if ($mainPlatform === ''){ $errors[] = 'Main platform is required.'; }
if (count($platforms) < 1){ $errors[] = 'Select at least one content platform.'; }
if ($whyJoin === '')    { $errors[] = 'Please tell us why you want to join VeltRex.'; }
if (!$terms)            { $errors[] = 'You must accept the terms & conditions.'; }

if ($errors) { foreach ($errors as $err) flash('error', $err); remember_old($_POST); redirect($back); }

// ---- File uploads (optional; hardened) ----
$maxBytes = (int) vtx_config('security.max_upload_bytes', 10 * 1024 * 1024);
$profilePicture = null; $portfolioFile = null;
$appUploadDir = VTX_ROOT . '/uploads/applications';
vtx_prepare_upload_dir($appUploadDir, true); // private; no direct web access

if (!empty($_FILES['profile_picture']) && ($_FILES['profile_picture']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $r = vtx_handle_upload($_FILES['profile_picture'], $appUploadDir, VTX_IMAGE_MIMES, min($maxBytes, 5 * 1024 * 1024), 'uploads/applications');
    if ($r->ok) { $profilePicture = $r->relative; } else { flash('error', 'Profile picture: ' . $r->message); }
}
if (!empty($_FILES['portfolio']) && ($_FILES['portfolio']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $allowed = VTX_IMAGE_MIMES + VTX_DOC_MIMES;
    $r = vtx_handle_upload($_FILES['portfolio'], $appUploadDir, $allowed, $maxBytes, 'uploads/applications');
    if ($r->ok) { $portfolioFile = $r->relative; } else { flash('error', 'Portfolio: ' . $r->message); }
}

// ---- Unique application reference ----
$reference = vtx_generate_reference('CRE');

try {
    $id = VeltrexDatabase::insert(
        'INSERT INTO creator_applications
            (reference, full_name, gaming_name, email, discord_username, age, country, main_game, main_platform,
             content_platforms, social_links, followers, average_views, content_experience, why_join,
             profile_picture, portfolio, portfolio_url, terms_accepted, status, applicant_ip, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'new\', ?, NOW())',
        [
            $reference, $fullName, $gamingName, $email, $discord ?: null, $age, $country, $mainGame, $mainPlatform,
            json_encode($platforms, JSON_UNESCAPED_UNICODE), $socialLinks ?: null, $followers, $avgViews, $experience ?: null, $whyJoin,
            $profilePicture, $portfolioFile, $portfolioUrl ?: null, 1, $ip,
        ]
    );
} catch (Throwable $e) {
    error_log('[VELTREX creator-app] ' . $e->getMessage());
    flash('error', 'We could not save your application right now. Please try again.');
    remember_old($_POST); redirect($back);
}

$app = [
    'id' => (int)$id, 'reference' => $reference, 'full_name' => $fullName, 'gaming_name' => $gamingName,
    'email' => $email, 'discord_username' => $discord, 'age' => $age, 'country' => $country,
    'main_game' => $mainGame, 'main_platform' => $mainPlatform, 'followers' => $followers, 'average_views' => $avgViews,
];

notify_creator_application_new_admin($app);
notify_creator_application_confirmation($app);

clear_old();
// Success page with reference number.
vtx_session_start();
$_SESSION['last_creator_reference'] = $reference;
redirect($base . '/creator-application-success.php?ref=' . urlencode($reference));
