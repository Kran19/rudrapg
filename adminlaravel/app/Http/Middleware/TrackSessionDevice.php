<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TrackSessionDevice
{
    /**
     * Record real client IP, user agent, and login timestamp inside the encrypted
     * web session for authenticated users so Super Admin Active Sessions displays
     * accurate live device details even when using the file session driver.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && $request->hasSession()) {
            $session = $request->session();
            $existing = $session->get('_device_meta', []);
            $loggedInAt = is_array($existing) && !empty($existing['logged_in_at'])
                ? (int) $existing['logged_in_at']
                : time();

            $newIp = (string) ($request->ip() ?? '');
            $newUa = substr((string) ($request->userAgent() ?? ''), 0, 255);

            if (
                !is_array($existing)
                || ($existing['ip'] ?? '') !== $newIp
                || ($existing['user_agent'] ?? '') !== $newUa
                || empty($existing['logged_in_at'])
            ) {
                $session->put('_device_meta', [
                    'ip' => $newIp,
                    'user_agent' => $newUa,
                    'logged_in_at' => $loggedInAt,
                ]);
            }
        }

        return $next($request);
    }
}
