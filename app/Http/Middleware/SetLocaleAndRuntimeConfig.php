<?php

namespace App\Http\Middleware;

use App\Models\BusinessProfile;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleAndRuntimeConfig
{
    private const SUPPORTED_LOCALES = ['en', 'hi', 'es'];

    public function handle(Request $request, Closure $next): Response
    {
        // 1. Live Locale Resolution (query override -> authenticated user pref -> session -> default 'en')
        $locale = null;
        if ($qLang = $request->query('lang')) {
            if (in_array($qLang, self::SUPPORTED_LOCALES, true)) {
                $locale = $qLang;
                if ($request->hasSession()) {
                    $request->session()->put('bp_locale', $locale);
                }
                if ($request->user()) {
                    $request->user()->update(['preferred_language' => $locale]);
                }
            }
        }

        if (! $locale && $request->hasSession() && $request->session()->has('bp_locale')) {
            $sess = $request->session()->get('bp_locale');
            if (in_array($sess, self::SUPPORTED_LOCALES, true)) {
                $locale = $sess;
            }
        }

        if (! $locale && $request->user()) {
            $pref = $request->user()->preferred_language;
            if (in_array($pref, self::SUPPORTED_LOCALES, true)) {
                $locale = $pref;
            }
        }

        $finalLocale = $locale ?: config('app.locale', 'en');
        app()->setLocale($finalLocale);
        Carbon::setLocale($finalLocale);

        // 2. Apply Dynamic Mail (SMTP) & AI Provider Config stored in Active Business Profile (non-empty overrides only)
        try {
            if (Schema::hasTable('business_profiles')) {
                $profile = BusinessProfile::current();
                if ($profile && $profile->exists) {
                    $mail = $profile->mail_settings ?? [];
                    if (! empty($mail['mailer']) && in_array($mail['mailer'], ['log', 'smtp', 'sendmail', 'array'], true)) {
                        config(['mail.default' => $mail['mailer']]);
                    }
                    if (($mail['mailer'] ?? '') === 'smtp' && ! empty($mail['host'])) {
                        $enc = (string) ($mail['encryption'] ?? 'tls');
                        config([
                            'mail.mailers.smtp.host' => $mail['host'],
                            'mail.mailers.smtp.port' => (int) ($mail['port'] ?? 587),
                            'mail.mailers.smtp.username' => $mail['username'] ?? null,
                            'mail.mailers.smtp.password' => $mail['password'] ?? null,
                            'mail.mailers.smtp.scheme' => $enc === 'ssl' ? 'smtps' : ($enc === 'none' ? null : 'smtp'),
                        ]);
                        if (app()->resolved('mail.manager') && ! app()->environment('testing')) {
                            Mail::purge('smtp');
                        }
                    }
                    if (! empty($mail['from_address'])) {
                        config(['mail.from.address' => $mail['from_address']]);
                    }
                    if (! empty($mail['from_name'])) {
                        config(['mail.from.name' => $mail['from_name']]);
                    }

                    $ai = $profile->ai_settings ?? [];
                    if (! empty($ai['provider'])) {
                        config(['services.ai.provider' => $ai['provider']]);
                    }
                    if (! empty($ai['api_key'])) {
                        config(['services.ai.api_key' => $ai['api_key']]);
                    }
                    if (! empty($ai['model'])) {
                        config(['services.ai.model' => $ai['model']]);
                    }
                    if (! empty($ai['base_url'])) {
                        config(['services.ai.base_url' => $ai['base_url']]);
                    }
                }
            }
        } catch (\Throwable) {
            // Fall back cleanly to .env configuration
        }

        return $next($request);
    }
}
