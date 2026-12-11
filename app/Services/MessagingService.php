<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class MessagingService
{
    /**
     * Send an email via configured SMTP or fallback mailer safely without crashing business flows.
     *
     * @return array{ok: bool, mailer: string, message: string}
     */
    public static function sendRawMail(string $toEmail, string $subject, string $body): array
    {
        $profile = BusinessProfile::current();
        $driver = self::effectiveMailDriver($profile);
        if (in_array($driver, ['brevo', 'resend', 'email_webhook'], true)) {
            return self::dispatchHttpsEmail(
                $driver,
                $toEmail,
                $subject,
                nl2br(e($body)),
                "Raw email '{$subject}'",
                $profile
            );
        }

        $mailer = (string) config('mail.default', 'log');
        try {
            Mail::raw($body, function ($msg) use ($toEmail, $subject) {
                $msg->to($toEmail)->subject($subject);
            });
            ActivityLog::record('messaging', 'email_sent', "Email '{$subject}' dispatched to {$toEmail} via {$mailer}.");

            return ['ok' => true, 'mailer' => $mailer, 'message' => "Email dispatched via '{$mailer}' to {$toEmail}."];
        } catch (\Throwable $e) {
            ActivityLog::record('messaging', 'email_failed', "Email '{$subject}' to {$toEmail} failed: ".$e->getMessage());

            return ['ok' => false, 'mailer' => $mailer, 'message' => $e->getMessage()];
        }
    }

    /**
     * Send a Laravel Mailable safely (via HTTPS API when configured for Railway/cloud, else Laravel Mail).
     *
     * @return array{ok: bool, mailer: string, message: string}
     */
    public static function sendMailable(string $toEmail, Mailable $mailable, string $summary): array
    {
        $profile = BusinessProfile::current();
        $driver = self::effectiveMailDriver($profile);
        if (in_array($driver, ['brevo', 'resend', 'email_webhook'], true)) {
            $subject = $mailable->envelope()->subject ?? ($mailable->mailSubject ?? $summary);
            $html = $mailable->render();

            return self::dispatchHttpsEmail($driver, $toEmail, (string) $subject, $html, $summary, $profile);
        }

        $mailer = (string) config('mail.default', 'log');
        try {
            Mail::to($toEmail)->send($mailable);
            ActivityLog::record('messaging', 'email_sent', "{$summary} -> {$toEmail} ({$mailer}).");

            return ['ok' => true, 'mailer' => $mailer, 'message' => "Sent to {$toEmail} via {$mailer}."];
        } catch (\Throwable $e) {
            ActivityLog::record('messaging', 'email_failed', "{$summary} failed: ".$e->getMessage());

            return ['ok' => false, 'mailer' => $mailer, 'message' => $e->getMessage()];
        }
    }

    public static function effectiveMailDriver(?BusinessProfile $profile = null): string
    {
        $profile ??= BusinessProfile::current();
        $configured = strtolower((string) ($profile->mail_settings['mailer'] ?? ''));

        return $configured !== '' ? $configured : (string) config('mail.default', 'log');
    }

    /**
     * Send transactional HTML email over HTTPS (port 443) for cloud platforms like Railway Free/Hobby.
     *
     * @return array{ok: bool, mailer: string, message: string}
     */
    private static function dispatchHttpsEmail(
        string $driver,
        string $toEmail,
        string $subject,
        string $html,
        string $summary,
        BusinessProfile $profile
    ): array {
        $mailCfg = $profile->mail_settings ?? [];
        $fromEmail = trim((string) ($mailCfg['from_address'] ?? config('mail.from.address', 'noreply@bizpilot.local')));
        $fromName = trim((string) ($mailCfg['from_name'] ?? $profile->business_name ?? 'BizPilot'));
        $apiKeyOrPass = trim((string) ($mailCfg['password'] ?? ''));
        $hostOrUrl = trim((string) ($mailCfg['host'] ?? ''));

        try {
            if ($driver === 'brevo') {
                if ($apiKeyOrPass === '' || $fromEmail === '') {
                    return ['ok' => false, 'mailer' => 'brevo', 'message' => 'Brevo API Key (in Password field) and From Email are required.'];
                }
                $res = Http::withHeaders([
                    'api-key' => $apiKeyOrPass,
                    'accept' => 'application/json',
                ])->timeout(12)->post('https://api.brevo.com/v3/smtp/email', [
                    'sender' => ['name' => $fromName, 'email' => $fromEmail],
                    'to' => [['email' => $toEmail]],
                    'subject' => $subject,
                    'htmlContent' => $html,
                ]);
                if ($res->successful()) {
                    ActivityLog::record('messaging', 'email_sent', "{$summary} -> {$toEmail} (brevo HTTPS).");

                    return ['ok' => true, 'mailer' => 'brevo', 'message' => "Sent to {$toEmail} via Brevo HTTPS API."];
                }
                $err = 'Brevo API error (HTTP '.$res->status().'): '.($res->json('message') ?? $res->body());
                ActivityLog::record('messaging', 'email_failed', "{$summary} failed: {$err}");

                return ['ok' => false, 'mailer' => 'brevo', 'message' => $err];
            }

            if ($driver === 'resend') {
                if ($apiKeyOrPass === '' || $fromEmail === '') {
                    return ['ok' => false, 'mailer' => 'resend', 'message' => 'Resend API Key (in Password field) and From Email are required.'];
                }
                $res = Http::withToken($apiKeyOrPass)->timeout(12)->post('https://api.resend.com/emails', [
                    'from' => "{$fromName} <{$fromEmail}>",
                    'to' => [$toEmail],
                    'subject' => $subject,
                    'html' => $html,
                ]);
                if ($res->successful()) {
                    ActivityLog::record('messaging', 'email_sent', "{$summary} -> {$toEmail} (resend HTTPS).");

                    return ['ok' => true, 'mailer' => 'resend', 'message' => "Sent to {$toEmail} via Resend HTTPS API."];
                }
                $err = 'Resend API error (HTTP '.$res->status().'): '.($res->json('message') ?? $res->body());
                ActivityLog::record('messaging', 'email_failed', "{$summary} failed: {$err}");

                return ['ok' => false, 'mailer' => 'resend', 'message' => $err];
            }

            if ($driver === 'email_webhook') {
                if ($hostOrUrl === '' || ! filter_var($hostOrUrl, FILTER_VALIDATE_URL)) {
                    return ['ok' => false, 'mailer' => 'email_webhook', 'message' => 'Paste a valid Google Apps Script / HTTPS Webhook URL in the Host/URL box.'];
                }
                $targetHost = parse_url($hostOrUrl, PHP_URL_HOST);
                $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
                if ($targetHost && ($targetHost === $appHost || str_contains($hostOrUrl, '/admin/settings'))) {
                    return ['ok' => false, 'mailer' => 'email_webhook', 'message' => 'Webhook URL cannot point to BizPilot itself — paste your Google Apps Script URL (https://script.google.com/macros/s/.../exec).'];
                }
                if (str_contains($hostOrUrl, '/macros/library/')) {
                    return ['ok' => false, 'mailer' => 'email_webhook', 'message' => 'You pasted the Google Apps Script Library URL — copy the Web App URL (starts with https://script.google.com/macros/s/... and ends with /exec).'];
                }
                $res = Http::timeout(15)->post($hostOrUrl, [
                    'to' => $toEmail,
                    'subject' => $subject,
                    'html' => $html,
                    'fromName' => $fromName,
                    'secret' => $apiKeyOrPass,
                ]);
                $rawBody = trim((string) $res->body());
                $lowerBody = strtolower($rawBody);
                if ($res->successful()) {
                    if ($lowerBody === 'forbidden' || str_contains($lowerBody, '"forbidden"')) {
                        $err = 'Google Apps Script returned "forbidden" — your Relay Secret in Settings does not match d.secret in Apps Script.';
                        ActivityLog::record('messaging', 'email_failed', "{$summary} failed: {$err}");

                        return ['ok' => false, 'mailer' => 'email_webhook', 'message' => $err];
                    }
                    if (str_contains($lowerBody, '<html') || str_contains($lowerBody, '<!doctype')) {
                        $detail = '';
                        if (preg_match('/(?:Exception|Error|TypeError|SyntaxError|ReferenceError)\s*:[^<\r\n]{4,180}/i', $rawBody, $m)) {
                            $detail = ' (' . trim(html_entity_decode(strip_tags($m[0]))) . ')';
                        } elseif (preg_match('/<title[^>]*>(.*?)<\/title>/is', $rawBody, $m)) {
                            $title = trim(html_entity_decode(strip_tags($m[1])));
                            if ($title !== '') {
                                $detail = " (Google page: {$title})";
                            }
                        }
                        $err = 'Google Apps Script returned a Google login/error page'.$detail.' — set "Who has access" to "Anyone" and click Edit (pencil) > Version: New version > Deploy.';
                        ActivityLog::record('messaging', 'email_failed', "{$summary} failed: {$err}");

                        return ['ok' => false, 'mailer' => 'email_webhook', 'message' => $err];
                    }

                    ActivityLog::record('messaging', 'email_sent', "{$summary} -> {$toEmail} (email_webhook).");

                    return ['ok' => true, 'mailer' => 'email_webhook', 'message' => "Sent to {$toEmail} via Gmail HTTPS Relay."];
                }
                $err = 'Email Webhook error (HTTP '.$res->status().').';
                ActivityLog::record('messaging', 'email_failed', "{$summary} failed: {$err}");

                return ['ok' => false, 'mailer' => 'email_webhook', 'message' => $err];
            }
        } catch (\Throwable $e) {
            ActivityLog::record('messaging', 'email_failed', "{$summary} failed: ".$e->getMessage());

            return ['ok' => false, 'mailer' => $driver, 'message' => $e->getMessage()];
        }

        return ['ok' => false, 'mailer' => $driver, 'message' => 'Unsupported HTTPS mail driver.'];
    }

    public static function isAutoEmailEnabled(string $event, ?BusinessProfile $profile = null): bool
    {
        $profile ??= BusinessProfile::current();
        $mailCfg = $profile->mail_settings ?? [];

        if (array_key_exists('auto_enabled', $mailCfg) && ! $mailCfg['auto_enabled']) {
            return false;
        }
        $events = $mailCfg['events'] ?? [];
        if (is_array($events) && array_key_exists($event, $events)) {
            return (bool) $events[$event];
        }

        return true;
    }

    /**
     * Automatically send a Mailable to a customer's email when enabled for that event.
     *
     * @return array{ok: bool, mailer: string, message: string}
     */
    public static function dispatchEmailEvent(
        string $event,
        ?string $email,
        Mailable $mailable,
        string $summary,
        ?BusinessProfile $profile = null
    ): array {
        $to = trim((string) $email);
        if ($to === '') {
            return ['ok' => false, 'mailer' => (string) config('mail.default', 'log'), 'message' => 'Recipient email missing.'];
        }
        if (! self::isAutoEmailEnabled($event, $profile)) {
            return ['ok' => false, 'mailer' => (string) config('mail.default', 'log'), 'message' => "Auto-email for '{$event}' is disabled."];
        }

        return self::sendMailable($to, $mailable, $summary);
    }

    /**
     * Dispatch WhatsApp message via Meta Cloud API or Webhook when configured, always returning fallback wa.me URL.
     *
     * @return array{sent: bool, channel: string, wa_link: string, detail: string}
     */
    public static function dispatchWhatsApp(string $phone, string $message, ?BusinessProfile $profile = null): array
    {
        $profile ??= BusinessProfile::current();
        $digits = UpiPaymentService::normalizeWhatsAppDigits($phone);
        $waLink = $digits !== ''
            ? 'https://wa.me/'.$digits.'?text='.rawurlencode($message)
            : 'https://wa.me/?text='.rawurlencode($message);

        $waCfg = $profile->whatsapp_settings ?? [];
        $mode = strtolower((string) ($waCfg['mode'] ?? 'link_only'));

        if ($digits === '') {
            return ['sent' => false, 'channel' => 'wa_link', 'wa_link' => $waLink, 'detail' => 'No valid phone number found for WhatsApp dispatch.'];
        }
        if ($mode === 'link_only') {
            return ['sent' => false, 'channel' => 'wa_link', 'wa_link' => $waLink, 'detail' => 'WhatsApp mode is Link-Only (auto-send is off).'];
        }

        try {
            $phoneNumberId = preg_replace('/\D+/', '', (string) ($waCfg['phone_number_id'] ?? '')) ?? '';
            $accessToken = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\s]+/u', '', (string) ($waCfg['access_token'] ?? '')) ?? '';

            if ($mode === 'meta_cloud' && $phoneNumberId !== '' && $accessToken !== '') {
                $url = 'https://graph.facebook.com/v19.0/'.$phoneNumberId.'/messages';
                $res = Http::withToken($accessToken)->timeout(8)->post($url, [
                    'messaging_product' => 'whatsapp',
                    'to' => $digits,
                    'type' => 'text',
                    'text' => ['body' => $message],
                ]);
                if ($res->successful()) {
                    ActivityLog::record('messaging', 'whatsapp_sent', "Sent Meta Cloud WhatsApp to {$digits}.");

                    return ['sent' => true, 'channel' => 'meta_cloud', 'wa_link' => $waLink, 'detail' => "Delivered WhatsApp via Meta Cloud API to {$digits}."];
                }

                $metaErr = trim((string) ($res->json('error.message') ?? ''));
                $errMsg = 'Meta Cloud API error (HTTP '.$res->status().')'.($metaErr !== '' ? ': '.$metaErr : '.');
                ActivityLog::record('messaging', 'whatsapp_failed', "{$errMsg} -> {$digits}");

                return ['sent' => false, 'channel' => 'wa_link', 'wa_link' => $waLink, 'detail' => $errMsg];
            } elseif ($mode === 'webhook' && ! empty($waCfg['webhook_url'])) {
                $res = Http::timeout(8)->post((string) $waCfg['webhook_url'], [
                    'phone' => $digits,
                    'message' => $message,
                    'business' => $profile->business_name,
                ]);
                if ($res->successful()) {
                    ActivityLog::record('messaging', 'whatsapp_sent', "Sent WhatsApp webhook to {$digits}.");

                    return ['sent' => true, 'channel' => 'webhook', 'wa_link' => $waLink, 'detail' => "Delivered WhatsApp via Webhook to {$digits}."];
                }

                $errMsg = 'Webhook responded with HTTP '.$res->status().'.';
                ActivityLog::record('messaging', 'whatsapp_failed', "{$errMsg} -> {$digits}");

                return ['sent' => false, 'channel' => 'wa_link', 'wa_link' => $waLink, 'detail' => $errMsg];
            }

            return ['sent' => false, 'channel' => 'wa_link', 'wa_link' => $waLink, 'detail' => 'WhatsApp credentials are incomplete for the selected mode.'];
        } catch (\Throwable $e) {
            ActivityLog::record('messaging', 'whatsapp_failed', 'WhatsApp dispatch failed: '.$e->getMessage());
        }

        return ['sent' => false, 'channel' => 'wa_link', 'wa_link' => $waLink, 'detail' => 'API unreachable; fallback wa.me link prepared.'];
    }

    /**
     * Resolve registered phone from direct input, CRM Customer record, or User account.
     */
    public static function resolveRegisteredPhone(?string $directPhone, ?string $email = null, ?int $customerId = null): ?string
    {
        if (! empty(trim((string) $directPhone))) {
            return trim((string) $directPhone);
        }
        if ($customerId) {
            $custPhone = Customer::withoutGlobalScope('business')->where('id', $customerId)->value('phone');
            if (! empty(trim((string) $custPhone))) {
                return trim((string) $custPhone);
            }
        }
        if (! empty(trim((string) $email))) {
            $email = trim((string) $email);
            $custPhone = Customer::withoutGlobalScope('business')->where('email', $email)->value('phone');
            if (! empty(trim((string) $custPhone))) {
                return trim((string) $custPhone);
            }
            $userPhone = User::where('email', $email)->value('phone');
            if (! empty(trim((string) $userPhone))) {
                return trim((string) $userPhone);
            }
        }

        return null;
    }

    public static function isAutoWhatsAppEnabled(string $event, ?BusinessProfile $profile = null): bool
    {
        $profile ??= BusinessProfile::current();
        $waCfg = $profile->whatsapp_settings ?? [];
        $mode = strtolower((string) ($waCfg['mode'] ?? 'link_only'));

        if (! in_array($mode, ['webhook', 'meta_cloud'], true)) {
            return false;
        }
        if (array_key_exists('auto_enabled', $waCfg) && ! $waCfg['auto_enabled']) {
            return false;
        }
        $events = $waCfg['events'] ?? [];
        if (is_array($events) && array_key_exists($event, $events)) {
            return (bool) $events[$event];
        }

        return true;
    }

    /**
     * Automatically send a WhatsApp update to a customer's registered phone when enabled for that event.
     *
     * @return array{sent: bool, channel: string, wa_link: string, detail: string}
     */
    public static function dispatchWhatsAppEvent(
        string $event,
        ?string $directPhone,
        string $message,
        ?string $email = null,
        ?int $customerId = null,
        ?BusinessProfile $profile = null
    ): array {
        $profile ??= BusinessProfile::current();
        if (! self::isAutoWhatsAppEnabled($event, $profile)) {
            return ['sent' => false, 'channel' => 'disabled', 'wa_link' => '', 'detail' => "Auto-WhatsApp for '{$event}' is disabled."];
        }

        $phone = self::resolveRegisteredPhone($directPhone, $email, $customerId);
        if (! $phone) {
            return ['sent' => false, 'channel' => 'no_phone', 'wa_link' => '', 'detail' => 'No registered phone number found for recipient.'];
        }

        return self::dispatchWhatsApp($phone, $message, $profile);
    }
}
