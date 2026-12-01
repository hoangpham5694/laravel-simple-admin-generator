<?php

namespace HoangPhamDev\SimpleAdminGenerator\Tests\Feature;

use HoangPhamDev\SimpleAdminGenerator\Tests\TestCase;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;

class AdminLoginTurnstileTest extends TestCase
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    private const CREDENTIALS = ['email' => 'admin@example.test', 'password' => 'test-password'];
    private const TOKEN = ['cf-turnstile-response' => 'login-token'];
    private const VALID_RESPONSE = ['success' => true, 'action' => 'admin_login', 'hostname' => 'package-development.test'];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'sag.login_captcha_provider' => 'turnstile',
            'sag.recaptcha.enabled' => true,
            'sag.turnstile' => [
                'site_key' => 'turnstile-public-key',
                'secret_key' => 'turnstile-private-key',
                'hostname' => ['first.example.test', 'package-development.test'],
            ],
        ]);

        Http::preventStrayRequests();
    }

    public function test_login_page_only_renders_the_selected_public_widget(): void
    {
        $this->get(route('sag.index'))->assertOk()
            ->assertSee('class="cf-turnstile mt-3"', false)
            ->assertSee('data-sitekey="turnstile-public-key"', false)
            ->assertSee('data-action="admin_login"', false)
            ->assertSee('https://challenges.cloudflare.com/turnstile/v0/api.js')
            ->assertDontSee('turnstile-private-key')
            ->assertDontSee('www.google.com/recaptcha');
    }

    public function test_login_requires_the_selected_providers_token(): void
    {
        Http::fake();

        $this->postJson(route('sag.login'), self::CREDENTIALS + ['g-recaptcha-response' => 'login-token'])
            ->assertUnprocessable()->assertJsonValidationErrors('cf-turnstile-response');

        Http::assertNothingSent();
    }

    #[DataProvider('invalidResponses')]
    public function test_login_rejects_unverified_tokens(array $overrides): void
    {
        Http::fake([self::VERIFY_URL => Http::response($overrides + self::VALID_RESPONSE)]);
        $guard = Mockery::mock(StatefulGuard::class);
        $guard->shouldNotReceive('attempt');
        Auth::shouldReceive('guard')->with('admin')->andReturn($guard);

        $this->from(route('sag.index'))->post(route('sag.login'), self::CREDENTIALS + self::TOKEN)
            ->assertRedirect(route('sag.index'))->assertSessionHasErrors('cf-turnstile-response');
    }

    public static function invalidResponses(): array
    {
        return [
            'expired or duplicate token' => [['success' => false, 'error-codes' => ['timeout-or-duplicate']]],
            'wrong action' => [['action' => 'contact']],
            'wrong hostname' => [['hostname' => 'another.example.test']],
        ];
    }

    public function test_verified_token_allows_any_hostname_when_the_list_is_empty(): void
    {
        config(['sag.turnstile.hostname' => ' , ']);
        Http::fake([self::VERIFY_URL => Http::response(
            ['hostname' => 'another.example.test'] + self::VALID_RESPONSE
        )]);
        $guard = Mockery::mock(StatefulGuard::class);
        $guard->expects('attempt')->with(self::CREDENTIALS, false)->andReturn(true);
        Auth::shouldReceive('guard')->with('admin')->andReturn($guard);

        $this->post(route('sag.login'), self::CREDENTIALS + self::TOKEN)
            ->assertRedirect(route('sag.dashboard'));
    }

    public function test_verified_token_allows_login(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(self::VALID_RESPONSE)]);
        $guard = Mockery::mock(StatefulGuard::class);
        $guard->expects('attempt')->with(self::CREDENTIALS, false)->andReturn(true);
        Auth::shouldReceive('guard')->with('admin')->andReturn($guard);

        $this->post(route('sag.login'), self::CREDENTIALS + self::TOKEN)
            ->assertRedirect(route('sag.dashboard'));

        Http::assertSent(fn ($request) => $request->url() === self::VERIFY_URL
            && $request->data() === ['secret' => 'turnstile-private-key', 'response' => 'login-token']);
    }
}
