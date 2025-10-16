<?php

namespace App\Http\Controllers\Kitchen\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /** GET /kitchen/login */
    public function showLoginForm()
    {
        if (Auth::guard('kitchen')->check()) {
            return redirect()->route('kitchen.dashboard');
        }
        return view('kitchen.auth.login');
    }

    /** POST /kitchen/login */
    public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => ['required','email'],
            'password' => ['required','string','min:3'],
        ]);

        $email = mb_strtolower(trim($data['email']));
        $password = $data['password'];

        // Sadece kitchen (ve istersen admin) rolleri
        $user = User::where('email', $email)
            ->whereIn('role', ['kitchen','admin'])
            ->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => 'Bu e-posta kayıtlı değil veya bu panele yetkisi yok.',
            ]);
        }

        // Şifre kontrolü (hash + olası düz metin durumu)
        if (! Hash::check($password, $user->password) && $user->password !== $password) {
            throw ValidationException::withMessages(['email' => 'Giriş bilgileri hatalı.']);
        }

        // Düz metin yakalandıysa tek seferde düzelt (cast otomatik hashler)
        if ($user->password === $password) {
            $user->password = $password;
            $user->save();
        }

        Auth::guard('kitchen')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('kitchen.dashboard'));
    }

    /** POST /kitchen/logout */
    public function logout(Request $request)
    {
        Auth::guard('kitchen')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('kitchen.login');
    }
}
