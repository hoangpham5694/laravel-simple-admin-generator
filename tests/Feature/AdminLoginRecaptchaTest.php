<?php

namespace HoangPhamDev\SimpleAdminGenerator\Tests\Feature;

use HoangPhamDev\SimpleAdminGenerator\Tests\TestCase;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Mockery;

class AdminLoginRecaptchaTest extends TestCase
{
    private const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';
    private const CREDENTIALS = ['email' => 'admin@example.test', 'password' => 'test-password'];
    private const TOKEN = ['g-recaptcha-response' => 'login-token'];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'sag.login_captcha_enabled' => true,
            'sag.login_captcha_provider' => 'recaptcha',
            'sag.recaptcha' => [
                'site_key' => 'public-test-key',
                'secret_key' => 'private-test-key',
                'hostname' => 'package-development.test',
                'min_score' => 0.5,
            ],
        ]);
    }

    public function test_login_page_only_exposes_the_public_key(): void
    {
        $this->get(route('sag.index'))->assertOk()
            ->assertSee('data-recaptcha-action="admin_login"', false)
            ->assertSee('data-recaptcha-site-key="public-test-key"', false)
            ->assertDontSee('private-test-key');
    }

    public function test_login_requires_a_token_when_enabled(): void
    {
        Http::fake();

        $this->postJson(route('sag.login'), self::CREDENTIALS)
            ->assertUnprocessable()->assertJsonValidationErrors('g-recaptcha-response');

        Http::assertNothingSent();
    }

    public function test_login_rejects_an_unverified_token(): void
    {
        foreach ([
            ['success' => false],
            ['action' => 'contact_inquiry'],
            ['hostname' => 'another.example.test'],
            ['score' => 0.4],
        ] as $invalid) {
            Http::fake([self::VERIFY_URL => Http::response($invalid + $this->validResponse())]);

            $this->from(route('sag.index'))->post(route('sag.login'), self::CREDENTIALS + self::TOKEN)
                ->assertRedirect(route('sag.index'))->assertSessionHasErrors('g-recaptcha-response');
        }
    }

    public function test_login_rejects_a_token_when_google_is_unreachable(): void
    {
        Http::fake([self::VERIFY_URL => Http::failedConnection()]);

        $this->from(route('sag.index'))->post(route('sag.login'), self::CREDENTIALS + self::TOKEN)
            ->assertRedirect(route('sag.index'))->assertSessionHasErrors('g-recaptcha-response');
    }

    public function test_verified_token_allows_any_hostname_when_the_list_is_empty(): void
    {
        config(['sag.recaptcha.hostname' => ' , ']);
        Http::fake([self::VERIFY_URL => Http::response(
            ['hostname' => 'another.example.test'] + $this->validResponse()
        )]);
        $this->expectSuccessfulAuthentication();

        $this->post(route('sag.login'), self::CREDENTIALS + self::TOKEN)
            ->assertRedirect(route('sag.dashboard'));
    }

    public function test_verified_token_allows_login(): void
    {
        config(['sag.recaptcha.hostname' => 'first.example.test, , package-development.test']);
        Http::fake([self::VERIFY_URL => Http::response($this->validResponse())]);
        $this->expectSuccessfulAuthentication();

        $this->post(route('sag.login'), self::CREDENTIALS + self::TOKEN)
            ->assertRedirect(route('sag.dashboard'));

        Http::assertSent(fn ($request) => $request->url() === self::VERIFY_URL
            && $request->data() === ['secret' => 'private-test-key', 'response' => 'login-token']);
    }

    public function test_disabled_recaptcha_allows_login_without_a_token(): void
    {
        config([
            'sag.login_captcha_enabled' => false,
            'sag.login_captcha_provider' => 'recaptcha',
            'sag.recaptcha.enabled' => true,
        ]);
        Http::fake();
        $this->get(route('sag.index'))->assertOk()->assertDontSee('g-recaptcha-response');
        $this->expectSuccessfulAuthentication();

        $this->post(route('sag.login'), self::CREDENTIALS)->assertRedirect(route('sag.dashboard'));

        Http::assertNothingSent();
    }

    private function expectSuccessfulAuthentication(): void
    {
        $guard = Mockery::mock(StatefulGuard::class);
        $guard->expects('attempt')->with(self::CREDENTIALS, false)->andReturn(true);
        Auth::shouldReceive('guard')->with('admin')->andReturn($guard);
    }

    private function validResponse(): array
    {
        return ['success' => true, 'action' => 'admin_login', 'hostname' => 'package-development.test', 'score' => 0.9];
    }
}
