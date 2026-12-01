<?php

namespace HoangPhamDev\SimpleAdminGenerator\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class Turnstile implements LoginCaptcha
{
    public function tokenField(): string
    {
        return 'cf-turnstile-response';
    }

    public function verify(string $token): bool
    {
        $secret = config('sag.turnstile.secret_key');
        $hostnames = CaptchaHostnames::parse(config('sag.turnstile.hostname'));

        if (!$secret || !config('sag.turnstile.site_key')
            || $token === '' || strlen($token) > 2048) {
            return false;
        }

        try {
            $response = Http::asForm()->connectTimeout(3)->timeout(8)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                ]);
        } catch (ConnectionException) {
            return false;
        }

        $result = $response->json();

        return $response->successful() && is_array($result)
            && ($result['success'] ?? false) === true
            && empty($result['error-codes'])
            && ($result['action'] ?? null) === self::ACTION
            && (!$hostnames || in_array($result['hostname'] ?? null, $hostnames, true));
    }
}
