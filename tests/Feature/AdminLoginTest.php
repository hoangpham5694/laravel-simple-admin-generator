<?php

namespace HoangPhamDev\SimpleAdminGenerator\Tests\Feature;

use HoangPhamDev\SimpleAdminGenerator\Tests\TestCase;
use Illuminate\Auth\GenericUser;

class AdminLoginTest extends TestCase
{
    public function test_authenticated_admin_is_redirected_from_login_to_dashboard(): void
    {
        $this->actingAs(new GenericUser(['id' => 1]), 'admin');

        $this->get(route('sag.index'))->assertRedirect(route('sag.dashboard'));
    }

    public function test_web_session_does_not_redirect_from_admin_login(): void
    {
        $this->actingAs(new GenericUser(['id' => 1]), 'web');

        $this->get(route('sag.index'))->assertOk()->assertViewIs('sag::login');
    }
}
