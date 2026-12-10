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
     * Send a Laravel Mailable safely.
     *
     * @return array{ok: bool, mailer: string, message: string}
     */
    public static function sendMailable(string $toEmail, Mailable $mailable, string $summary): array
    {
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
