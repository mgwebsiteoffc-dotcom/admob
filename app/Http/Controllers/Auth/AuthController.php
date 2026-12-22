<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Tenancy\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly TenantManager $tenants) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::withoutGlobalScopes()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Invalid credentials.']);
        }

        if (! $user->is_active) {
            return back()->withErrors(['email' => 'This account is deactivated.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->saveQuietly();

        AuditLog::record('auth.login', ['outcome' => 'success']);

        if ($user->is_superadmin) {
            return redirect()->intended(route('superadmin.dashboard'));
        }

        return redirect()->intended(route('app.products.home'));
    }

    public function showRegister(): View
    {
        return view('auth.register', ['plans' => config('qcomos.plans')]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'company' => ['required', 'string', 'max:160'],
            'brand_name' => ['nullable', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'plan_code' => ['nullable', 'string', 'in:'.implode(',', array_keys(config('qcomos.plans')))],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()],
            'terms' => ['accepted'],
        ]);

        $org = $this->tenants->onboard([
            'name' => $data['name'],
            'company' => $data['company'],
            'brand_name' => $data['brand_name'] ?? $data['company'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'gstin' => $data['gstin'] ?? null,
            'plan_code' => $data['plan_code'] ?? config('qcomos.default_plan'),
            'password' => $data['password'],
        ]);

        $user = User::withoutGlobalScopes()->where('email', $data['email'])->first();
        Auth::login($user);
        $request->session()->regenerate();

        AuditLog::record('tenant.onboarded', [
            'organization_id' => $org->id,
            'auditable_type' => Organization::class,
            'auditable_id' => $org->id,
            'outcome' => 'success',
        ]);

        return redirect()->route('app.products.index')->with('status', 'Welcome to QcomOS — your 14-day trial has started.');
    }

    public function logout(Request $request): RedirectResponse
    {
        AuditLog::record('auth.logout', ['outcome' => 'success']);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
