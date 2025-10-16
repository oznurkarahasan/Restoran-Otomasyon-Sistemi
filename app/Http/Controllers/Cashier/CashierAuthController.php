<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class CashierAuthController extends Controller
{
    public function showLoginForm()
    {
        return view('cashier.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string'],
        ]);

        if (config('app.debug')) {
            Log::info('Cashier login CSRF/debug', [
                'session_token' => $request->session()->token(),
                'request_token' => $request->input('_token'),
                'ip' => $request->ip(),
                'ua' => substr((string) $request->userAgent(), 0, 255),
            ]);
        }

        $remember = $request->boolean('remember');

        $attempt = Auth::guard('cashier')->attempt(
            array_merge($credentials, ['role' => 'cashier']),
            $remember
        );

        if ($attempt) {
            $request->session()->regenerate();
            // Önceden bir admin sayfası "intended" olarak kalmış olabilir; temizle
            $request->session()->forget('url.intended');
            Log::info('Cashier login successful', [
                'email' => $request->input('email'),
                'ip' => $request->ip(),
            ]);
            // Doğrudan kasa dashboard'a yönlendir
            return redirect()->route('cashier.dashboard');
        }

        Log::warning('Cashier login failed', [
            'email' => $request->input('email'),
            'ip' => $request->ip(),
        ]);

        throw ValidationException::withMessages([
            'email' => __('E‑posta veya şifre hatalı ya da kasa yetkiniz yok.'),
        ])->redirectTo(route('cashier.login'));
    }

    public function logout(Request $request)
    {
        Log::info('Cashier logout attempt', [
            'email' => Auth::guard('cashier')->check() ? Auth::guard('cashier')->user()->email : 'guest',
            'ip' => $request->ip(),
            'method' => $request->method(),
        ]);

        if ($request->isMethod('GET')) {
            Auth::guard('cashier')->logout();
            $request->session()->forget('login_cashier_59ba36addc2b2f9401580f014c7f58ea4e30989d');
            $request->session()->regenerateToken();
            return redirect()->route('cashier.login')->with('message', 'Başarıyla çıkış yaptınız.');
        }

        Auth::guard('cashier')->logout();
        $request->session()->forget('login_cashier_59ba36addc2b2f9401580f014c7f58ea4e30989d');
        $request->session()->regenerateToken();

        if (config('app.debug')) {
            Log::info('Cashier CSRF token rotated', [
                'token' => $request->session()->token(),
            ]);
        }

        if (app('router')->has('landing')) {
            return redirect()->route('landing')->with('message', __('Başarıyla çıkış yaptınız.'))
                ->withHeaders([
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                    'Pragma' => 'no-cache',
                    'Expires' => 'Sat, 01 Jan 2000 00:00:00 GMT',
                ]);
        }

        return redirect()->route('cashier.login')->with('message', 'Başarıyla çıkış yaptınız.')
            ->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => 'Sat, 01 Jan 2000 00:00:00 GMT',
            ])->setStatusCode(303);
    }
}


