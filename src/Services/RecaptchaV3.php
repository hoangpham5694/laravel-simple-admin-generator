<?php

namespace HoangPhamDev\SimpleAdminGenerator\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class RecaptchaV3 implements LoginCaptcha
{
    public function tokenField(): ?string
    {
        return config('sag.login_captcha_provider') === 'recaptcha' || config('sag.recaptcha.enabled')
            ? 'g-recaptcha-response'
            : null;
    }

    public function verify(string $token): bool
    {
        $secret = config('sag.recaptcha.secret_key');
        $hostnames = CaptchaHostnames::parse(config('sag.recaptcha.hostname'));
        $threshold = config('sag.recaptcha.min_score');

        if (!$secret || !config('sag.recaptcha.site_key')
            || !is_numeric($threshold) || $threshold < 0 || $threshold > 1) {
            return false;
        }

        try {
            $response = Http::asForm()->connectTimeout(3)->timeout(8)
                ->post('https://www.google.com/recaptcha/api/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                ]);
        } catch (ConnectionException) {
            return false;
        }

        $result = $response->json();
        $score = $result['score'] ?? null;

        return $response->successful() && is_array($result)
            && ($result['success'] ?? false) === true
            && empty($result['error-codes'])
            && ($result['action'] ?? null) === self::ACTION
            && (!$hostnames || in_array($result['hostname'] ?? null, $hostnames, true))
            && is_numeric($score) && $score >= $threshold && $score <= 1;
    }
}
