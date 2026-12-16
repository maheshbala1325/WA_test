<?php

namespace App\Http\Middleware;

use App\Services\TenancyManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateSuperAdmin
{
    public function __construct(protected TenancyManager $tenancy) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->tenancy->isCentralHost($request->getHost())) {
            abort(404);
        }

        $guard = Auth::guard('super_admin');

        if (! $guard->check() || ! $guard->user()?->is_active) {
            if ($guard->check()) {
                $guard->logout();
            }

            return redirect()->route('super_admin.login');
        }

        return $next($request);
    }
}
