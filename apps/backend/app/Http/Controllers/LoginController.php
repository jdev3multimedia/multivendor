<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLog;
use App\Domain\Tenants\Models\TenantMembership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('panels.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Those credentials do not match.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        AuditLog::record($request, 'auth.login', 'user', $request->user()->id);

        return redirect()->to($this->homeFor($request->user()));
    }

    public function logout(Request $request): RedirectResponse
    {
        AuditLog::record($request, 'auth.logout', 'user', $request->user()->id);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public static function homeFor($user): string
    {
        if ($user->is_platform_admin) {
            return '/admin';
        }

        $role = TenantMembership::query()->where('user_id', $user->id)->value('role');

        return $role === 'vendor' ? '/vendor' : '/admin';
    }
}
