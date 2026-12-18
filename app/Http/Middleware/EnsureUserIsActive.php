<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            // EĞER KULLANICI AD VEYA YEREL VERİTABANINDA PASİFE ALINDIysa ANINDA OTURUMU KAPAT
            if (!$user->status) {
                Auth::logout();
                
                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                return redirect()->route('login')->withErrors([
                    'login' => 'Hesabınız Active Directory üzerinde pasife alındığı için oturumunuz sonlandırılmıştır.'
                ]);
            }
        }

        return $next($request);
    }
}
