<?php
/**
 * VELTREX — Contact form handler.
 * Save to MySQL + notify admin + confirmation to sender. Never loses data on email failure.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/notifications.php';

$base = vtx_base_path();
$redirectBack = $base . '/contact.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect($redirectBack); }
csrf_verify();

// Honeypot + minimum time
if (input_string($_POST, 'website', 200) !== '') { redirect($redirectBack); }

// Rate limiting
$ip = vtx_client_ip();
$max = (int) vtx_config('security.form_rate_limit', 10);
$window = (int) vtx_config('security.form_rate_window', 300);
if (!rate_limit_check('contact:' . $ip, $max, $window)) {
    flash('error', 'Too many submissions. Please wait a few minutes and try again.');
    remember_old($_POST); redirect($redirectBack);
}

$fullName = input_string($_POST, 'full_name', 150);
$email    = input_email($_POST, 'email');
$subject  = input_string($_POST, 'subject', 250);
$message  = input_string($_POST, 'message', 5000);

$errors = [];
if ($fullName === '') { $errors[] = 'Full name is required.'; }
if ($email === '')    { $errors[] = 'A valid email is required.'; }
if ($subject === '')  { $errors[] = 'Subject is required.'; }
if ($message === '')  { $errors[] = 'Message is required.'; }

if ($errors) {
    foreach ($errors as $err) flash('error', $err);
    remember_old($_POST); redirect($redirectBack);
}

try {
    $id = VeltrexDatabase::insert(
        'INSERT INTO contact_messages (full_name, email, subject, message, ip, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
        [$fullName, $email, $subject, $message, $ip]
    );
} catch (Throwable $e) {
    error_log('[VELTREX contact] ' . $e->getMessage());
    flash('error', 'We could not save your message right now. Please try again.');
    remember_old($_POST); redirect($redirectBack);
}

$msg = ['full_name' => $fullName, 'email' => $email, 'subject' => $subject, 'message' => $message];

// Email events; failure logged, data safe.
notify_contact_new_admin($msg);
notify_contact_confirmation($msg);

clear_old();
flash('success', 'Thank you! Your message has been received. We will get back to you soon.');
redirect($redirectBack);
