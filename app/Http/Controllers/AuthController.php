<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Services\LdapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    protected LdapService $ldapService;

    public function __construct(LdapService $ldapService)
    {
        $this->ldapService = $ldapService;
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => 'required|string',
            'password' => 'required|string'
        ]);

        $field = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        // 1. Yerel Kullanıcı Girişi (Local Admin / DB User)
        if (Auth::attempt([$field => $credentials['login'], 'password' => $credentials['password'], 'status' => true], $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = auth()->user();
            $user->forceFill(['last_login_at' => now()])->save();

            AuditService::logAuth('auth.login_success', "{$user->full_name} ({$user->username}) yerel hesap ile sisteme giriş yaptı.", 'info', $user->username);

            // Tüm kullanıcılar giriş yaptıklarında doğrudan ana hizmet portallarına (3 büyük kutu) yönlendirilir
            return redirect()->route('portal');
        }

        // 2. Active Directory / LDAP Girişi
        if ($this->ldapService->isEnabled()) {
            $ldapUser = $this->ldapService->authenticate($credentials['login'], $credentials['password']);

            if ($ldapUser && is_array($ldapUser)) {
                $user = $this->ldapService->syncUser($ldapUser);
                
                Auth::login($user, $request->boolean('remember'));
                $request->session()->regenerate();

                AuditService::logAuth('auth.login_success', "{$user->full_name} ({$user->username}) Active Directory etki alanı üzerinden başarıyla giriş yaptı.", 'info', $user->username);

                // Tüm kullanıcılar giriş yaptıklarında doğrudan ana hizmet portallarına (3 büyük kutu) yönlendirilir
                return redirect()->route('portal')
                    ->with('success', "Active Directory ile giriş yapıldı. Hoş geldiniz {$user->full_name}.");
            }
        }

        AuditService::logAuth('auth.login_failed', "'{$credentials['login']}' kullanıcısı için sisteme hatalı giriş denemesi yapıldı.", 'warning', $credentials['login']);

        return back()->withErrors(['login' => 'Kullanıcı adı veya şifre hatalı.'])->onlyInput('login');
    }

    public function logout(Request $request)
    {
        $user = auth()->user();
        if ($user) {
            AuditService::logAuth('auth.logout', "{$user->full_name} ({$user->username}) oturumu sonlandırdı.", 'info', $user->username);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    /**
     * Interactive Simulation / Demo Mode 1-Click Role Login (only active when DEMO_MODE=true)
     */
    public function demoLogin(Request $request, string $role)
    {
        if (!filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN)) {
            abort(404);
        }

        $map = [
            'admin'    => 'admin@example.com',
            'it'       => 'it@example.com',
            'erp'      => 'erp@example.com',
            'manager'  => 'manager@example.com',
            'employee' => 'user@example.com',
        ];

        $email = $map[$role] ?? null;
        if (!$email) {
            abort(404);
        }

        $user = \App\Models\User::where('email', $email)->where('status', true)->first();
        if (!$user) {
            return redirect()->route('login')->withErrors([
                'login' => 'Demo kullanıcıları bulunamadı. Lütfen "php artisan migrate --seed" çalıştırın.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->route('portal')
            ->with('success', "Demo Simülasyon Modu: {$user->full_name} ({$user->role_badge}) olarak giriş yapıldı.");
    }
}
