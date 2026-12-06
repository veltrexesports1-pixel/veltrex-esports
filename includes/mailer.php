<?php
/**
 * VELTREX ESPORTS — email notification system built on PHPMailer.
 *
 * - SMTP credentials come ONLY from environment/secure config (never public files).
 * - Every send is recorded in `email_logs`; failures are logged, data is kept.
 * - Professional HTML + text templates with VeltRex branding.
 * - Application/order flows NEVER depend on email success.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

// currency-agnostic; defined in notifications.php but mailer stays independent

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

// Load PHPMailer (composer vendor; works on cPanel).
$autoload = VTX_ROOT . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
}

final class VeltrexMailer
{
    public static function adminAddress(): string
    {
        $addr = vtx_config('mail.admin_to', '');
        if (is_string($addr) && $addr !== '') {
            return $addr;
        }
        $setting = null;
        try {
            $setting = VeltrexDatabase::scalar("SELECT `value` FROM site_settings WHERE `key` = 'contact_email' LIMIT 1");
        } catch (Throwable $e) { /* ignore */ }
        if (is_string($setting) && $setting !== '') {
            return $setting;
        }
        return (string) vtx_config('mail.from_email', 'no-reply@veltrex.esports');
    }

    /**
     * Send an HTML email. Never throws. Returns success.
     *
     * @param string|string[] $to
     */
    public static function send(
        string|array $to,
        string $subject,
        string $htmlBody,
        ?string $textBody = null,
        string $event = 'general',
        array $context = [],
        ?string $replyTo = null,
    ): bool {
        $recipients = array_values(array_filter(array_map(
            fn($a) => trim((string) $a),
            is_array($to) ? $to : [$to],
        ), fn($a) => $a !== '' && filter_var($a, FILTER_VALIDATE_EMAIL)));

        $logId = self::logStart($event, $recipients, $subject, $context);

        if (!vtx_config('mail.enabled', true)) {
            self::logEnd($logId, false, 'Mail disabled in configuration.');
            return false;
        }
        if ($recipients === []) {
            self::logEnd($logId, false, 'No valid recipient address.');
            return false;
        }
        if (!class_exists(PHPMailer::class)) {
            self::logEnd($logId, false, 'PHPMailer library not installed (run composer install).');
            return false;
        }

        try {
            $mail = new PHPMailer(true);

            $transport = (string) vtx_config('mail.transport', 'smtp');
            if ($transport === 'smtp') {
                $mail->isSMTP();
                $mail->Host = (string) vtx_config('mail.host', '');
                $mail->Port = (int) vtx_config('mail.port', 587);
                $enc = strtolower((string) vtx_config('mail.encryption', 'tls'));
                if ($enc === 'ssl') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                } elseif ($enc === 'tls') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                } else {
                    $mail->SMTPSecure = '';
                    $mail->SMTPAutoTLS = false;
                }
                $user = (string) vtx_config('mail.username', '');
                if ($user !== '') {
                    $mail->SMTPAuth = true;
                    $mail->Username = $user;
                    $mail->Password = (string) vtx_config('mail.password', '');
                } else {
                    $mail->SMTPAuth = false;
                }
                $mail->Timeout = (int) vtx_config('mail.timeout', 15);
            } elseif ($transport === 'sendmail') {
                $mail->isSendmail();
            } else {
                $mail->isMail(); // PHP mail()
            }

            // Secure transport verification when TLS/SSL active (can be relaxed via config).
            $mail->SMTPOptions = ['ssl' => [
                'verify_peer'       => filter_var(vtx_env('SMTP_VERIFY_PEER', 'true'), FILTER_VALIDATE_BOOL),
                'verify_peer_name'  => filter_var(vtx_env('SMTP_VERIFY_PEER', 'true'), FILTER_VALIDATE_BOOL),
                'allow_self_signed' => filter_var(vtx_env('SMTP_ALLOW_SELF_SIGNED', 'false'), FILTER_VALIDATE_BOOL),
            ]];

            $mail->CharSet  = 'UTF-8';
            $mail->Encoding = 'base64';
            $mail->setFrom((string) vtx_config('mail.from_email', 'no-reply@veltrex.esports'), (string) vtx_config('mail.from_name', 'VELTREX ESPORTS'));

            foreach ($recipients as $address) {
                $mail->addAddress($address);
            }
            if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                $mail->addReplyTo($replyTo);
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = $textBody ?? self::htmlToText($htmlBody);
            $mail->XMailer = 'VeltrexMailer';

            $mail->send();
            self::logEnd($logId, true, null);
            return true;
        } catch (PHPMailerException $e) {
            self::logEnd($logId, false, $e->getMessage());
            return false;
        } catch (Throwable $e) {
            self::logEnd($logId, false, $e->getMessage());
            return false;
        }
    }

    private static function htmlToText(string $html): string
    {
        $text = preg_replace('/<(br|\/p|\/div|\/tr|\/h[1-6])\s*\/?>/i', "\n", $html) ?? $html;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text);
    }

    private static function logStart(string $event, array $recipients, string $subject, array $context): ?int
    {
        try {
            $id = VeltrexDatabase::insert(
                'INSERT INTO email_logs (event, recipient, subject, body_excerpt, status, context, created_at)
                 VALUES (?, ?, ?, NULL, \'queued\', ?, NOW())',
                [
                    $event,
                    implode(',', $recipients),
                    mb_substr($subject, 0, 500),
                    json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]
            );
            return (int) $id;
        } catch (Throwable $e) {
            return null; // logging must never break sending
        }
    }

    private static function logEnd(?int $id, bool $ok, ?string $error): void
    {
        if ($id === null) {
            return;
        }
        try {
            VeltrexDatabase::query(
                'UPDATE email_logs SET status = ?, error = ?, sent_at = ? WHERE id = ?',
                [$ok ? 'sent' : 'failed', $error ? mb_substr($error, 0, 2000) : null, $ok ? date('Y-m-d H:i:s') : null, $id]
            );
        } catch (Throwable $e) { /* never break */ }
    }
}
