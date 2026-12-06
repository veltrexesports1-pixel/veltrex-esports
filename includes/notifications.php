<?php
/**
 * VELTREX ESPORTS — notification events.
 *
 * Thin layer over VeltrexMailer + branded templates.
 * Every event saves data first; email failure NEVER loses application/order data.
 */

declare(strict_types=1);

require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/functions.php';

// ---------------------------------------------------------------------
// Branded HTML email template
// ---------------------------------------------------------------------
function vtx_email_template(string $title, string $bodyHtml, ?string $ctaLabel = null, ?string $ctaUrl = null, ?string $preheader = null): string
{
    $brand   = 'VELTREX ESPORTS';
    $site    = vtx_config('app.url', 'http://localhost');
    $purple  = '#8B35FF';
    $neon    = '#B45CFF';
    $bg      = '#08080D';
    $panel   = '#11111B';
    $text    = '#FFFFFF';
    $muted   = '#A3A3B5';
    $base    = rtrim(is_string($site) ? $site : '', '/');

    // Resolve logo URL; inline as hosted image. Email clients need absolute URLs.
    $logoUrl = $base . '/public/logo.png';

    // Branded layout template (includes/email-templates/layout.php)
    return require __DIR__ . '/email-templates/layout.php';
}

// ---------------------------------------------------------------------
// CREATOR events
// ---------------------------------------------------------------------
function notify_creator_application_new_admin(array $app): void
{
    $admin = VeltrexMailer::adminAddress();
    $body  = '<p>A new <strong>content creator application</strong> has been submitted.</p>'
        . vtx_kv_table([
            'Reference'   => $app['reference'] ?? '',
            'Full name'   => $app['full_name'] ?? '',
            'Gaming name' => $app['gaming_name'] ?? '',
            'Email'       => $app['email'] ?? '',
            'Discord'     => $app['discord_username'] ?? '',
            'Main game'   => $app['main_game'] ?? '',
            'Platform'    => $app['main_platform'] ?? '',
            'Country'     => $app['country'] ?? '',
        ]);
    VeltrexMailer::send($admin, 'New creator application — ' . ($app['reference'] ?? ''),
        vtx_email_template('New creator application', $body, 'Review in admin', vtx_config('app.url', '') . '/admin/applications.php'),
        null, 'creator.application.admin', $app);
}

function notify_creator_application_confirmation(array $app): void
{
    $body = '<p>Hi ' . e((string) ($app['full_name'] ?? '')) . ',</p>'
        . '<p>Thank you for applying to join <strong>VeltRex</strong> as a content creator. Your application has been received and our team will review it.</p>'
        . vtx_kv_table(['Application reference' => $app['reference'] ?? ''])
        . '<p>Please keep this reference number for any follow-up. You will hear from us by email.</p>';
    VeltrexMailer::send((string) $app['email'], 'We received your creator application — ' . ($app['reference'] ?? ''),
        vtx_email_template('Application received', $body), null, 'creator.application.confirmation', $app);
}

function notify_creator_accepted(string $email, string $name, string $reference): void
{
    $body = '<p>Hi ' . e($name) . ',</p><p>Great news — your creator application <strong>' . e($reference) . '</strong> has been <strong>accepted</strong>. Welcome to the VeltRex family! Our team will reach out with next steps.</p>';
    VeltrexMailer::send($email, 'Your creator application was accepted — VeltRex', vtx_email_template('Application accepted', $body, 'Join the Discord', 'https://discord.gg/hcPXGVucka'), null, 'creator.application.accepted', ['reference' => $reference]);
}

function notify_creator_rejected(string $email, string $name, string $reference, ?string $note = null): void
{
    $body = '<p>Hi ' . e($name) . ',</p><p>Thank you for your interest. After review, we are unable to move forward with application <strong>' . e($reference) . '</strong> at this time.</p>'
        . ($note ? '<p>' . e($note) . '</p>' : '') . '<p>We encourage you to apply again in the future.</p>';
    VeltrexMailer::send($email, 'Update on your creator application — ' . $reference, vtx_email_template('Application update', $body), null, 'creator.application.rejected', ['reference' => $reference]);
}

function notify_creator_more_info(string $email, string $name, string $reference, ?string $message = null): void
{
    $body = '<p>Hi ' . e($name) . ',</p><p>We need a bit more information to complete your review of application <strong>' . e($reference) . '</strong>.</p>'
        . ($message ? '<p>' . e($message) . '</p>' : '<p>Our team will contact you shortly with details.</p>');
    VeltrexMailer::send($email, 'Additional information requested — ' . $reference, vtx_email_template('Additional information', $body), null, 'creator.application.more_info', ['reference' => $reference]);
}

// ---------------------------------------------------------------------
// STAFF events
// ---------------------------------------------------------------------
function notify_staff_application_new_admin(array $app): void
{
    $admin = VeltrexMailer::adminAddress();
    $body  = '<p>A new <strong>staff application</strong> has been submitted.</p>'
        . vtx_kv_table([
            'Reference' => $app['reference'] ?? '',
            'Name'      => $app['full_name'] ?? '',
            'Email'     => $app['email'] ?? '',
            'Position'  => $app['position'] ?? '',
            'Country'   => $app['country'] ?? '',
            'Discord'   => $app['discord_username'] ?? '',
        ]);
    VeltrexMailer::send($admin, 'New staff application — ' . ($app['reference'] ?? ''),
        vtx_email_template('New staff application', $body, 'Review in admin', vtx_config('app.url', '') . '/admin/staff-applications.php'),
        null, 'staff.application.admin', $app);
}

function notify_staff_application_confirmation(array $app): void
{
    $body = '<p>Hi ' . e((string) ($app['full_name'] ?? '')) . ',</p>'
        . '<p>We have received your application for <strong>' . e((string) ($app['position'] ?? '')) . '</strong>. Thank you for your interest in VeltRex.</p>'
        . vtx_kv_table(['Application reference' => $app['reference'] ?? ''])
        . '<p>Our recruitment team will review your application and contact you by email.</p>';
    VeltrexMailer::send((string) $app['email'], 'We received your staff application — ' . ($app['reference'] ?? ''),
        vtx_email_template('Application received', $body), null, 'staff.application.confirmation', $app);
}

function notify_staff_shortlisted(string $email, string $name, string $reference): void
{
    $body = '<p>Hi ' . e($name) . ',</p><p>Congratulations! Your application <strong>' . e($reference) . '</strong> has been <strong>shortlisted</strong>. Our team will contact you with next steps.</p>';
    VeltrexMailer::send($email, 'You have been shortlisted — VeltRex', vtx_email_template('Shortlisted', $body), null, 'staff.application.shortlisted', ['reference' => $reference]);
}

function notify_staff_interview(string $email, string $name, string $reference, ?string $details = null): void
{
    $body = '<p>Hi ' . e($name) . ',</p><p>You are invited to interview for your VeltRex application <strong>' . e($reference) . '</strong>.</p>'
        . ($details ? '<p>' . e($details) . '</p>' : '<p>Our recruitment team will send scheduling details shortly.</p>');
    VeltrexMailer::send($email, 'Interview invitation — VeltRex', vtx_email_template('Interview invitation', $body), null, 'staff.application.interview', ['reference' => $reference]);
}

function notify_staff_accepted(string $email, string $name, string $reference): void
{
    $body = '<p>Hi ' . e($name) . ',</p><p>Great news — your application <strong>' . e($reference) . '</strong> has been <strong>accepted</strong>. Welcome to the VeltRex team!</p>';
    VeltrexMailer::send($email, 'Your staff application was accepted — VeltRex', vtx_email_template('Application accepted', $body), null, 'staff.application.accepted', ['reference' => $reference]);
}

function notify_staff_rejected(string $email, string $name, string $reference, ?string $note = null): void
{
    $body = '<p>Hi ' . e($name) . ',</p><p>Thank you for applying. We will not be moving forward with application <strong>' . e($reference) . '</strong> at this time.</p>'
        . ($note ? '<p>' . e($note) . '</p>' : '');
    VeltrexMailer::send($email, 'Update on your staff application — ' . $reference, vtx_email_template('Application update', $body), null, 'staff.application.rejected', ['reference' => $reference]);
}

function notify_staff_more_info(string $email, string $name, string $reference, ?string $message = null): void
{
    $body = '<p>Hi ' . e($name) . ',</p><p>We need additional information to proceed with application <strong>' . e($reference) . '</strong>.</p>' . ($message ? '<p>' . e($message) . '</p>' : '');
    VeltrexMailer::send($email, 'Additional information requested — ' . $reference, vtx_email_template('Additional information', $body), null, 'staff.application.more_info', ['reference' => $reference]);
}

// ---------------------------------------------------------------------
// STORE events
// ---------------------------------------------------------------------
function notify_order_new_admin(array $order, array $items): void
{
    VeltrexMailer::send(VeltrexMailer::adminAddress(), 'New store order — ' . ($order['order_number'] ?? ''),
        vtx_email_template('New order', order_email_body($order, $items)), null, 'store.order.admin', $order);
}

function notify_order_confirmation_customer(array $order, array $items): void
{
    $email = (string) ($order['email'] ?? '');
    if ($email === '') {
        return;
    }
    $body = '<p>Hi ' . e((string) ($order['full_name'] ?? '')) . ',</p><p>Thank you for your order! We have received it and will process it shortly.</p>'
        . order_email_body($order, $items)
        . '<p>Track your order with order number <strong>' . e((string) ($order['order_number'] ?? '')) . '</strong>.</p>';
    VeltrexMailer::send($email, 'Order confirmation — ' . ($order['order_number'] ?? ''), vtx_email_template('Order confirmed', $body, 'Track order', vtx_config('app.url', '') . '/store/track.php?order=' . urlencode((string) ($order['order_number'] ?? ''))), null, 'store.order.confirmation', $order);
}

function notify_order_status(array $order, string $status): void
{
    $email = (string) ($order['email'] ?? '');
    if ($email === '') {
        return;
    }
    $event = match ($status) {
        'Shipped'   => 'store.order.shipped',
        'Delivered' => 'store.order.delivered',
        default     => 'store.order.status',
    };
    $title = match ($status) {
        'Shipped'   => 'Your order has shipped',
        'Delivered' => 'Your order has been delivered',
        'Cancelled' => 'Your order was cancelled',
        default     => 'Order status update',
    };
    $body = '<p>Hi ' . e((string) ($order['full_name'] ?? '')) . ',</p>'
        . '<p>Your order <strong>' . e((string) ($order['order_number'] ?? '')) . '</strong> status is now <strong>' . e($status) . '</strong>.</p>'
        . order_email_body($order, order_items_for($order['id'] ?? 0));
    $mailSubject = $title . ' — ' . ($order['order_number'] ?? '');
    VeltrexMailer::send($email, $mailSubject, vtx_email_template($title, $body, 'Track order', vtx_config('app.url', '') . '/store/track.php?order=' . urlencode((string) ($order['order_number'] ?? ''))), null, $event, $order);
}

function order_email_body(array $order, array $items): string
{
    $rows = '';
    foreach ($items as $item) {
        $rows .= '<tr>'
            . '<td style="padding:8px;border-bottom:1px solid #23233a;color:#fff;">' . e((string) ($item['product_name'] ?? '')) . '</td>'
            . '<td style="padding:8px;border-bottom:1px solid #23233a;color:#A3A3B5;">' . e((string) ($item['size'] ?? '')) . ' ' . e((string) ($item['color'] ?? '')) . '</td>'
            . '<td style="padding:8px;border-bottom:1px solid #23233a;color:#A3A3B5;">' . (int) ($item['quantity'] ?? 1) . '</td>'
            . '<td style="padding:8px;border-bottom:1px solid #23233a;color:#fff;text-align:right;">' . e(format_money((float) ($item['unit_price'] ?? 0) * (int) ($item['quantity'] ?? 1), (string) ($order['currency'] ?? 'USD'))) . '</td>'
            . '</tr>';
    }
    return '<p><strong>Order ' . e((string) ($order['order_number'] ?? '')) . '</strong></p>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:12px 0;">' . $rows . '</table>'
        . '<p style="text-align:right;color:#fff;font-weight:700;">Total: ' . e(format_money((float) ($order['total'] ?? 0), (string) ($order['currency'] ?? 'USD'))) . '</p>'
        . vtx_kv_table([
            'Payment method' => $order['payment_method'] ?? '',
            'Status'         => $order['status'] ?? 'Pending',
            'Shipping'       => trim(($order['address'] ?? '') . ', ' . ($order['city'] ?? '') . ' ' . ($order['postal_code'] ?? '')),
        ]);
}

function order_items_for(int|string $orderId): array
{
    try {
        return VeltrexDatabase::fetchAll('SELECT * FROM order_items WHERE order_id = ?', [$orderId]);
    } catch (Throwable $e) {
        return [];
    }
}

// ---------------------------------------------------------------------
// CONTACT events
// ---------------------------------------------------------------------
function notify_contact_new_admin(array $msg): void
{
    $body = '<p>A new <strong>contact message</strong> has been received.</p>'
        . vtx_kv_table([
            'Name'    => $msg['full_name'] ?? '',
            'Email'   => $msg['email'] ?? '',
            'Subject' => $msg['subject'] ?? '',
        ])
        . '<p style="white-space:pre-line;">' . e((string) ($msg['message'] ?? '')) . '</p>';
    VeltrexMailer::send(VeltrexMailer::adminAddress(), 'Contact message — ' . ($msg['subject'] ?? ''),
        vtx_email_template('New contact message', $body, null, null), null, 'contact.new.admin', $msg,
        (string) ($msg['email'] ?? ''));
}

function notify_contact_confirmation(array $msg): void
{
    $body = '<p>Hi ' . e((string) ($msg['full_name'] ?? '')) . ',</p>'
        . '<p>Thank you for contacting VeltRex. We received your message and will get back to you as soon as possible.</p>'
        . vtx_kv_table(['Subject' => $msg['subject'] ?? '']);
    VeltrexMailer::send((string) $msg['email'], 'We received your message — VeltRex', vtx_email_template('Message received', $body), null, 'contact.confirmation', $msg);
}

// ---------------------------------------------------------------------
// helpers
// ---------------------------------------------------------------------
function vtx_kv_table(array $pairs): string
{
    $rows = '';
    foreach ($pairs as $k => $v) {
        $rows .= '<tr><td style="padding:6px 10px;color:#A3A3B5;">' . e((string) $k) . '</td>'
            . '<td style="padding:6px 10px;color:#fff;font-weight:600;">' . e((string) $v) . '</td></tr>';
    }
    return '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:14px 0;background:#0d0d16;border-radius:8px;border:1px solid #23233a;width:100%;">' . $rows . '</table>';
}
