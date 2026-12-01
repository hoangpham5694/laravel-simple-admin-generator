<?php

namespace HoangPhamDev\SimpleAdminGenerator\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\Request;

class RequireSuperUser implements AuthenticatesRequests
{
    public function handle(Request $request, Closure $next)
    {
        $admin = $request->user('admin');
        if (!$admin) {
            return redirect()->route('sag.login');
        }

        abort_unless((int) $admin->is_super_user === 1, 403);

        return $next($request);
    }
}
