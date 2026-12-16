<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\TenancyManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(protected TenancyManager $tenancy) {}

    public function showLogin(Request $request): View|RedirectResponse
    {
        if (! $this->tenancy->isCentralHost($request->getHost())) {
            abort(404);
        }

        if (Auth::guard('super_admin')->check()) {
            return redirect()->route('super_admin.dashboard');
        }

        return view('super-admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        if (! $this->tenancy->isCentralHost($request->getHost())) {
            abort(404);
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('super_admin')->attempt([
            'email' => strtolower(trim($credentials['email'])),
            'password' => $credentials['password'],
            'is_active' => true,
        ], $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Invalid super admin credentials or inactive account.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('super_admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('super_admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('super_admin.login');
    }
}
