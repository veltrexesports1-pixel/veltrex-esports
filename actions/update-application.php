<?php
/**
 * VELTREX ADMIN — application management actions (creator + staff).
 * CSRF + permissions; status changes; internal notes; assign; emails; archive.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/notifications.php';
require_once dirname(__DIR__) . '/includes/uploads.php';

admin_require('applications.update');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(vtx_base_path() . '/admin/'); }
csrf_verify();

$base = vtx_base_path();
$type = ($_POST['type'] ?? '') === 'staff' ? 'staff' : 'creator';
$id   = (int)($_POST['id'] ?? 0);
$action = (string)($_POST['_action'] ?? '');
$backUrl = $base . '/admin/' . ($type === 'staff' ? 'staff-applications.php' : 'applications.php');
if ($id <= 0) { flash('error', 'Invalid application.'); redirect($backUrl); }

$table = $type === 'staff' ? 'staff_applications' : 'creator_applications';

$app = null;
try { $app = VeltrexDatabase::fetch("SELECT * FROM `{$table}` WHERE id = ? LIMIT 1", [$id]); } catch (Throwable $e) {}
if (!$app) { flash('error', 'Application not found.'); redirect($backUrl); }

$name = (string)($app['full_name'] ?? '');
$email = (string)($app['email'] ?? '');
$reference = (string)($app['reference'] ?? '');

switch ($action) {
    case 'set_status':
        $status = (string)($_POST['status'] ?? '');
        $allowed = $type === 'staff'
            ? ['new','reviewing','shortlisted','interview','accepted','rejected','archived']
            : ['new','reviewing','shortlisted','accepted','rejected','more_info','archived'];
        if (!in_array($status, $allowed, true)) { flash('error','Invalid status.'); redirect($backUrl . '?id=' . $id); }

        VeltrexDatabase::query("UPDATE `{$table}` SET status = ?, updated_at = NOW() WHERE id = ?", [$status, $id]);
        admin_audit(admin_id(), 'application.status', $table, $id, $status);

        // optional triggered emails
        $notify = !empty($_POST['send_email']);
        if ($notify && $email !== '') {
            if ($type === 'staff') {
                match ($status) {
                    'shortlisted' => notify_staff_shortlisted($email, $name, $reference),
                    'interview'   => notify_staff_interview($email, $name, $reference, trim((string)($_POST['email_message'] ?? '')) ?: null),
                    'accepted'    => notify_staff_accepted($email, $name, $reference),
                    'rejected'    => notify_staff_rejected($email, $name, $reference, trim((string)($_POST['email_message'] ?? '')) ?: null),
                    default       => null,
                };
            } else {
                match ($status) {
                    'accepted' => notify_creator_accepted($email, $name, $reference),
                    'rejected' => notify_creator_rejected($email, $name, $reference, trim((string)($_POST['email_message'] ?? '')) ?: null),
                    'more_info'=> notify_creator_more_info($email, $name, $reference, trim((string)($_POST['email_message'] ?? '')) ?: null),
                    default    => null,
                };
            }
        }
        flash('success', 'Status updated.' . ($notify ? ' Notification email queued.' : ''));
        break;

    case 'add_note':
        $note = trim((string)($_POST['note'] ?? ''));
        if ($note === '') { flash('error','Note cannot be empty.'); break; }
        $note = mb_substr($note, 0, 5000);
        VeltrexDatabase::insert('INSERT INTO application_notes (application_type, application_id, admin_id, note, created_at) VALUES (?, ?, ?, ?, NOW())',
            [$type, $id, admin_id(), $note]);
        // mirror into application internal_notes for quick view
        $existingNotes = trim((string)($app['internal_notes'] ?? ''));
        $stamp = '[' . date('Y-m-d H:i') . ' ' . (admin_user()['name'] ?? 'admin') . '] ' . $note;
        VeltrexDatabase::query("UPDATE `{$table}` SET internal_notes = ?, updated_at = NOW() WHERE id = ?", [trim($existingNotes . "\n" . $stamp), $id]);
        admin_audit(admin_id(), 'application.note', $table, $id, null);
        flash('success','Note added.');
        break;

    case 'assign':
        $assigned = (int)($_POST['assigned_to'] ?? 0) ?: null;
        VeltrexDatabase::query("UPDATE `{$table}` SET assigned_to = ?, updated_at = NOW() WHERE id = ?", [$assigned, $id]);
        admin_audit(admin_id(), 'application.assign', $table, $id, $assigned ? (string)$assigned : null);
        flash('success','Assignment updated.');
        break;

    case 'archive':
        VeltrexDatabase::query("UPDATE `{$table}` SET status='archived'" . ($type==='staff' ? ", archived=1" : '') . ", updated_at=NOW() WHERE id = ?", [$id]);
        admin_audit(admin_id(), 'application.archive', $table, $id, null);
        flash('success','Application archived.');
        break;

    case 'delete':
        admin_require('applications.delete');
        try {
            VeltrexDatabase::query('DELETE FROM application_notes WHERE application_type = ? AND application_id = ?', [$type, $id]);
            // remove uploaded application documents
            foreach (['cv_file','portfolio_file','portfolio','profile_picture'] as $col) {
                if (isset($app[$col]) && is_string($app[$col]) && $app[$col] !== '') { vtx_delete_upload($app[$col]); }
            }
            VeltrexDatabase::query("DELETE FROM `{$table}` WHERE id = ?", [$id]);
            admin_audit(admin_id(), 'application.delete', $table, $id, null);
            flash('success','Application deleted.');
        } catch (Throwable $e) { flash('error','Could not delete application.'); }
        redirect($backUrl);
        break;

    case 'send_email':
        // explicit email actions (staff requirement): shortlist / interview / acceptance / rejection
        $kind = (string)($_POST['email_kind'] ?? '');
        $message = trim((string)($_POST['email_message'] ?? ''));
        if ($email === '') { flash('error','No applicant email.'); break; }
        if ($type === 'staff') {
            match ($kind) {
                'shortlisted' => notify_staff_shortlisted($email,$name,$reference),
                'interview'   => notify_staff_interview($email,$name,$reference,$message ?: null),
                'accepted'    => notify_staff_accepted($email,$name,$reference),
                'rejected'    => notify_staff_rejected($email,$name,$reference,$message ?: null),
                'more_info'   => notify_staff_more_info($email,$name,$reference,$message ?: null),
                default       => null,
            };
        } else {
            match ($kind) {
                'accepted' => notify_creator_accepted($email,$name,$reference),
                'rejected' => notify_creator_rejected($email,$name,$reference,$message ?: null),
                'more_info'=> notify_creator_more_info($email,$name,$reference,$message ?: null),
                default    => null,
            };
        }
        admin_audit(admin_id(), 'application.email', $table, $id, $kind);
        flash('success','Email queued. Check Email Logs for delivery status.');
        break;

    default:
        flash('error','Unknown action.');
}

redirect($backUrl . '?id=' . $id);
