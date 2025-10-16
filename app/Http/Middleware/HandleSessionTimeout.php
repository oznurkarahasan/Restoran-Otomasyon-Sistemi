<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HandleSessionTimeout
{
    /**
     * Oturumun hareketsiz kalma sınırı (saniye).
     * İstersen .env/config'ten okunacak hale getirebilirsin.
     */
    protected int $idleSeconds;

    public function __construct()
    {
        // Varsayılan: session.lifetime (dakika) * 60
        $this->idleSeconds = (int) config('session.lifetime', 120) * 60;
    }

    /**
     * Tanımlı tüm guard'lar arasında oturumu açık kullanıcı var mı?
     */
    protected function firstAuthenticatedGuard(): ?string
    {
        foreach (array_keys(config('auth.guards', [])) as $guard) {
            try {
                if (Auth::guard($guard)->check()) {
                    return $guard;
                }
            } catch (\Throwable $e) {
                // tanımsız/custom guard sorunlarını sessizce atla
                continue;
            }
        }
        return null;
    }

    public function handle(Request $request, Closure $next)
    {
        // Bu middleware'in kendini tetiklediği API'leri istersen hariç tut
        // if ($request->is('api/session/*')) {
        //     return $next($request);
        // }

        // Son aktivite zamanını oku (yoksa "şimdi" kabul et)
        $lastActivity = (int) $request->session()->get('last_activity', time());

        // Hareketsizlik süresi aşıldıysa: TÜM tanımlı guard'lardan güvenli çıkış yap
        if (time() - $lastActivity >= $this->idleSeconds) {
            foreach (array_keys(config('auth.guards', [])) as $guard) {
                try {
                    if (Auth::guard($guard)->check()) {
                        Auth::guard($guard)->logout();
                    }
                } catch (\Throwable $e) {
                    // yok say
                }
            }

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // JSON isteklerde 419/440 tarzı yanıt dönebilirsin; burada sayfaya yönlendiriyoruz
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Session expired'], 419);
            }
            return redirect()->route('session.expired');
        }

        // İleride SessionActivityTracker bunu güncelliyor; yine de emniyet için dokunmak istersen:
        // $request->session()->put('last_activity', time());

        return $next($request);
    }
}
