<?php
/**
 * VELTREX — Staff application handler.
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
$back = $base . '/recruitment.php#apply';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect($back); }
csrf_verify();

if (input_string($_POST, 'website', 200) !== '') { redirect($back); }

$ip = vtx_client_ip();
if (!rate_limit_check('staff-app:' . $ip, (int) vtx_config('security.form_rate_limit', 10), (int) vtx_config('security.form_rate_window', 300))) {
    flash('error', 'Too many submissions. Please wait and try again.'); remember_old($_POST); redirect($back);
}

$fullName = input_string($_POST, 'full_name', 150);
$email    = input_email($_POST, 'email');
$phone    = input_string($_POST, 'phone', 50);
$age      = input_int($_POST, 'age', 16, 99);
$country  = input_string($_POST, 'country', 100);
$discord  = input_string($_POST, 'discord_username', 100);
$position = input_string($_POST, 'position', 150);
$prevExp  = input_string($_POST, 'previous_experience', 4000);
$skills   = input_string($_POST, 'skills', 2000);
$portUrl  = input_url($_POST, 'portfolio_url');
$linkedin = input_url($_POST, 'linkedin_url');
$prevOrg  = input_string($_POST, 'previous_organizations', 2000);
$avail    = input_string($_POST, 'availability', 150);
$langs    = input_string($_POST, 'languages', 250);
$whyJoin  = input_string($_POST, 'why_join', 4000);
$whatBring= input_string($_POST, 'what_can_you_bring', 4000);
$privacy  = !empty($_POST['privacy_accepted']);

$errors = [];
if ($fullName === '') { $errors[] = 'Full name is required.'; }
if ($email === '')    { $errors[] = 'A valid email is required.'; }
if ($position === '') { $errors[] = 'Please select a position.'; }
if ($whyJoin === '')  { $errors[] = 'Please tell us why you want to join VeltRex.'; }
if (!$privacy)        { $errors[] = 'You must accept the privacy policy.'; }

if ($errors) { foreach ($errors as $err) flash('error', $err); remember_old($_POST); redirect($back); }

// ---- File uploads: CV (PDF), portfolio (PDF/image); private ----
$maxBytes = (int) vtx_config('security.max_upload_bytes', 10 * 1024 * 1024);
$cvFile = null; $portfolioFile = null;
$appUploadDir = VTX_ROOT . '/uploads/applications';
vtx_prepare_upload_dir($appUploadDir, true); // no direct web access

if (!empty($_FILES['cv_file']) && ($_FILES['cv_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    // CV: PDF only
    $r = vtx_handle_upload($_FILES['cv_file'], $appUploadDir, VTX_DOC_MIMES, $maxBytes, 'uploads/applications');
    if ($r->ok) { $cvFile = $r->relative; } else { flash('error', 'CV: ' . $r->message); }
}
if (!empty($_FILES['portfolio_file']) && ($_FILES['portfolio_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $allowed = VTX_IMAGE_MIMES + VTX_DOC_MIMES;
    $r = vtx_handle_upload($_FILES['portfolio_file'], $appUploadDir, $allowed, $maxBytes, 'uploads/applications');
    if ($r->ok) { $portfolioFile = $r->relative; } else { flash('error', 'Portfolio: ' . $r->message); }
}

$reference = vtx_generate_reference('STF');

// map position -> id if available
$positionId = null;
try { $positionId = VeltrexDatabase::scalar('SELECT id FROM staff_positions WHERE title = ? LIMIT 1', [$position]); } catch (Throwable $e) {}

try {
    $id = VeltrexDatabase::insert(
        'INSERT INTO staff_applications
            (reference, full_name, email, phone, age, country, discord_username, position, position_id,
             previous_experience, skills, portfolio_url, linkedin_url, previous_organizations, availability, languages,
             why_join, what_can_you_bring, cv_file, portfolio_file, privacy_accepted, status, archived, applicant_ip, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'new\', 0, ?, NOW())',
        [
            $reference, $fullName, $email, $phone ?: null, $age, $country ?: null, $discord ?: null, $position, $positionId ? (int)$positionId : null,
            $prevExp ?: null, $skills ?: null, $portUrl ?: null, $linkedin ?: null, $prevOrg ?: null, $avail ?: null, $langs ?: null,
            $whyJoin, $whatBring ?: null, $cvFile, $portfolioFile, 1, $ip,
        ]
    );
} catch (Throwable $e) {
    error_log('[VELTREX staff-app] ' . $e->getMessage());
    flash('error', 'We could not save your application right now. Please try again.');
    remember_old($_POST); redirect($back);
}

$app = ['id' => (int)$id, 'reference' => $reference, 'full_name' => $fullName, 'email' => $email, 'position' => $position, 'country' => $country, 'discord_username' => $discord];

notify_staff_application_new_admin($app);
notify_staff_application_confirmation($app);

clear_old();
vtx_session_start();
$_SESSION['last_staff_reference'] = $reference;
redirect($base . '/staff-application-success.php?ref=' . urlencode($reference));
