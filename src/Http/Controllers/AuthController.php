<?php

namespace HoangPhamDev\SimpleAdminGenerator\Http\Controllers;

use App\Http\Controllers\Controller;
use HoangPhamDev\SimpleAdminGenerator\Models\Admin;
use HoangPhamDev\SimpleAdminGenerator\Services\LoginCaptcha;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function index()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('sag.dashboard');
        }

        return view('sag::login', [
            'captchaField' => config('sag.login_captcha_enabled') === true
                ? app(LoginCaptcha::class)->tokenField()
                : null,
            'captchaAction' => LoginCaptcha::ACTION,
        ]);
    }

    public function login(Request $request)
    {
        $captcha = config('sag.login_captcha_enabled') === true ? app(LoginCaptcha::class) : null;

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if ($captcha !== null) {
            $captchaField = $captcha->tokenField();
            $validated = $request->validate([
                $captchaField => ['required', 'string', 'max:4096'],
            ], [
                $captchaField.'.required' => 'Complete CAPTCHA verification and try again.',
            ]);

            if (!$captcha->verify($validated[$captchaField])) {
                return back()->withErrors([
                    $captchaField => 'Could not verify CAPTCHA. Please try again.',
                ])->withInput($request->only('email', 'remember'));
            }
        }

        if (Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect(route('sag.dashboard'));
        }
        return back()->withErrors([
            'password' => 'The provided credentials do not match our records.',
        ])->onlyInput('password');
    }

    public function logout()
    {
        Auth::guard('admin')->logout();
        return redirect(route('sag.login'));
    }

    public function profile(): \Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|Application
    {
        $meta = [
            'title' => 'Admin Profile',
            'breadcrumbs' => [
                [
                    'name' => 'Home',
                    'url' => route('sag.dashboard')
                ],
                [
                    'name' => 'Profile',
                ]
            ]
        ];
        $admin = Admin::query()->findOrFail(Auth::guard('admin')->user()->id);
        return view('sag::user.profile', compact('meta', 'admin'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        $currentHash = $admin->getAuthPassword();
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password:admin'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $updated = $admin->newQuery()
            ->whereKey($admin->getKey())
            ->where('password', $currentHash)
            ->update([
                'password' => Hash::make($validated['password']),
                'remember_token' => Str::random(60),
            ]);

        if (!$updated) {
            throw ValidationException::withMessages([
                'current_password' => 'Your password has changed. Enter your current password and try again.',
            ]);
        }

        $request->session()->regenerate(true);

        return redirect()->route('sag.profile')->with('success', 'Password updated successfully.');
    }
}
