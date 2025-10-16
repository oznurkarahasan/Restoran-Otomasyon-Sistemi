<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureCashier
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check() || auth()->user()->role !== 'cashier') {
            return redirect()->route('cashier.login');
        }
        return $next($request);
    }
}


