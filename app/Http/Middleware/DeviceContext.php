<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class DeviceContext
{
    public function handle(Request $request, Closure $next)
    {
        // Prefer headers, fallback to input fields, then cookies
        $uuid = $request->header('X-Device-Id')
            ?: $request->input('customer_uuid')
            ?: $request->cookie('customer_uuid');
        $name = $request->header('X-Guest-Name')
            ?: $request->input('guest_name')
            ?: $request->cookie('guest_name');

        if (is_string($uuid)) {
            $uuid = trim($uuid);
        }
        if (is_string($name)) {
            $name = trim($name);
        }

        if ($uuid) {
            $request->attributes->set('customer_uuid', $uuid);
        }
        if ($name) {
            $request->attributes->set('guest_name', $name);
        }

        return $next($request);
    }
}
