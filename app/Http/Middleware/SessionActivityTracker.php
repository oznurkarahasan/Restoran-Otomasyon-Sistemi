<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SessionActivityTracker
{
    /**
     * Tüm tanımlı guard'lar arasında oturum açık olan ilk kullanıcıyı bul.
     * Var olmayan/custom guard hataları sessizce atlanır.
     */
    protected function detectActiveGuard(): array
    {
        $activeGuard = null;
        $user = null;

        foreach (array_keys(config('auth.guards', [])) as $guardName) {
            try {
                $guard = Auth::guard($guardName);
            } catch (\Throwable $e) {
                continue; // tanımsız/bozuk guard
            }

            if ($guard->check()) {
                $activeGuard = $guardName;
                $user = $guard->user();
                break; // ilk bulunan yeterli
            }
        }

        return [$activeGuard, $user];
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        [$guard, $user] = $this->detectActiveGuard();

        if ($user) {
            // (Opsiyonel) "çok sık yazmayı" engelle: 60 sn'de bir güncelle
            $lastWrite = (int) $request->session()->get('last_activity_write_at', 0);
            if (time() - $lastWrite >= 60) {
                // Eloquent üzerinden yaz: doğru tabloya (users/customers/waiters/...) gider
                // Kolon yoksa migration eklemelisin (aşağıda not var)
                $user->forceFill(['last_activity' => now()])->saveQuietly();

                // Session'a da yaz
                $request->session()->put('last_activity', time());
                $request->session()->put('last_activity_write_at', time());
            }
        }

        return $next($request);
    }
}
