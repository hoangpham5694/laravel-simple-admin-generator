<?php

namespace HoangPhamDev\SimpleAdminGenerator\Tests\Feature;

use HoangPhamDev\SimpleAdminGenerator\Tests\TestCase;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Hash;

class AdminProfilePasswordTest extends TestCase
{
    public function test_admin_can_change_only_their_own_password(): void
    {
        $admin = $this->createAdmin();
        $otherAdmin = $this->createAdmin();
        $otherHash = $otherAdmin->password;
        $rememberToken = $admin->remember_token;

        $this->actingAs($admin, 'admin')->put(route('sag.profile.password'), [
            'id' => $otherAdmin->id,
            'current_password' => 'current-password',
            'password' => 'replacement-password',
            'password_confirmation' => 'replacement-password',
        ])->assertRedirect(route('sag.profile'))->assertSessionHas('success');

        $this->assertTrue(Hash::check('replacement-password', $admin->fresh()->password));
        $this->assertNotSame($rememberToken, $admin->fresh()->remember_token);
        $this->assertSame($otherHash, $otherAdmin->fresh()->password);
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_password_change_requires_current_password_and_confirmation(): void
    {
        $admin = $this->createAdmin();
        $originalHash = $admin->password;

        $this->actingAs($admin, 'admin')->from(route('sag.profile'))->put(route('sag.profile.password'), [
            'current_password' => 'wrong-password',
            'password' => 'replacement-password',
            'password_confirmation' => 'unmatched-password',
        ])->assertRedirect(route('sag.profile'))->assertSessionHasErrors(['current_password', 'password']);

        $this->assertSame($originalHash, $admin->fresh()->password);
        $this->assertNull(session()->getOldInput('current_password'));
        $this->assertNull(session()->getOldInput('password'));
    }

    public function test_new_password_must_have_at_least_eight_characters(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'admin')->putJson(route('sag.profile.password'), [
            'current_password' => 'current-password',
            'password' => 'Ab1!xyz',
            'password_confirmation' => 'Ab1!xyz',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->assertSame($admin->password, $admin->fresh()->password);
    }

    public function test_guest_cannot_change_a_password(): void
    {
        $this->put(route('sag.profile.password'))->assertRedirect(route('sag.index'));
    }

    private function createAdmin(): User
    {
        $model = new class extends User {
            protected $table = 'admins';
        };
        $admin = $model->newQuery()->forceCreate([
            'first_name' => 'Test',
            'last_name' => 'Admin',
            'email' => uniqid('profile-test-') . '@example.test',
            'password' => Hash::make('current-password'),
            'remember_token' => 'old-remember-token',
        ]);

        $this->beforeApplicationDestroyed(fn () => $admin->delete());

        return $admin;
    }
}
