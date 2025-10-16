<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RedirectIfAuthenticated
{
    /**
     * guest:* çağrılarında, oturum açıksa nereye yönleneceğini belirler.
     * - customer guard'ı açıksa: QR menü (/table/{token})
     * - diğer guard'lar: intended('/') (varsayılan davranış)
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  mixed ...$guards
     */
    public function handle(Request $request, Closure $next, ...$guards)
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            try {
                if (Auth::guard($guard)->check()) {
                    if ($guard === 'customer') {
                        // Daha önce girilmiş QR masası -> yoksa ONLINE sanal masa
                        $token = (string) $request->session()->get('active_table_token', '');
                        if ($token === '') {
                            $token = (string) config('order.virtual_table_token', 'ONLINE');
                            $request->session()->put('active_table_token', $token);
                        }
                        return redirect()->route('customer.table.token', ['token' => $token]);
                    }

                    // Diğer guard'lar için varsayılan davranış
                    return redirect()->intended('/');
                }
            } catch (\Throwable $e) {
                // Tanımsız guard vs. ise sessizce atla
                continue;
            }
        }

        return $next($request);
    }
}
