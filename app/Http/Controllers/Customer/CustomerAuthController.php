<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CustomerAuthController extends Controller
{
    public function showRegister()
    {
        return view('customer.auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required','string','max:120'],
            'email'    => ['required','email','unique:customers,email'],
            'phone'    => ['nullable','string','max:30','unique:customers,phone'],
            'password' => ['required','min:6','confirmed'],
        ]);

        $email = mb_strtolower($data['email']);

        $customer = Customer::create([
            'name'     => $data['name'],
            'email'    => $email,
            'phone'    => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
        ]);

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        // Başarılı kayıt → hedefe yönlendir
        return $this->redirectAfterAuth($request);
    }

    public function showLogin()
    {
        return view('customer.auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => ['required','email'],
            'password' => ['required','string'],
        ]);

        $email    = mb_strtolower((string) $request->input('email'));
        $password = (string) $request->input('password');
        $remember = $request->boolean('remember');

        if (Auth::guard('customer')->attempt(['email' => $email, 'password' => $password], $remember)) {
            $request->session()->regenerate();
            // Başarılı giriş → hedefe yönlendir
            return $this->redirectAfterAuth($request);
        }

        return back()
            ->withErrors(['email' => 'Giriş bilgileri hatalı veya hesap bulunamadı.'])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing'); // veya route('customer.login')
    }

    /**
     * Login/Kayıt sonrası hedef yönlendirme sırası:
     * 1) Güvenli "next" parametresi varsa oraya,
     * 2) Yoksa daha önce girilen QR masasına (active_table_token),
     * 3) O da yoksa ONLINE sanal masaya.
     */
    private function redirectAfterAuth(Request $request)
    {
        // 1) Güvenli next
        $next = $request->input('next');
        if ($next && Str::startsWith($next, url('/'))) {
            return redirect()->to($next);
        }

        // 2) Son girilen QR masası
        $token = (string) $request->session()->get('active_table_token', '');

        // 3) Hiç yoksa ONLINE sanal masa
        if ($token === '') {
            $token = (string) config('order.virtual_table_token', 'ONLINE');
            $request->session()->put('active_table_token', $token);
        }

        return redirect()->route('customer.table.token', ['token' => $token]);
    }
}
