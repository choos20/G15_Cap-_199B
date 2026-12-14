<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ExpireInactiveSession
{
    public const TIMEOUT_SECONDS = 900;
    public const SESSION_KEY = 'last_user_activity_at';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return $next($request);
        }

        $lastActivity = (int) $request->session()->get(self::SESSION_KEY, now()->timestamp);
        // Returning to the Android app is a foreground user action. It refreshes
        // the inactivity clock only while the underlying Laravel session exists.
        $isAndroidAppResume = $request->routeIs('session.activity')
            && $request->header('X-ProjectLink-App-Resume') === '1';
        $isAndroidAppDocument = $request->header('Sec-Fetch-Dest') === 'document'
            && strpos((string) $request->userAgent(), 'ProjectLinkAndroid') !== false;

        if (! $isAndroidAppResume && ! $isAndroidAppDocument
            && now()->timestamp - $lastActivity >= self::TIMEOUT_SECONDS) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->flash('inactive_logout', true);

            return $request->expectsJson()
                ? response()->json(['message' => 'Session expired due to inactivity.'], 401)
                : redirect()->route('login');
        }

        // Only explicit user activity or navigation extends this deadline.
        // Background polling requests must not keep abandoned sessions alive.
        if ($request->routeIs('session.activity') || $request->header('Sec-Fetch-Dest') === 'document') {
            $lastActivity = now()->timestamp;
        }
        $request->session()->put(self::SESSION_KEY, $lastActivity);

        return $next($request);
    }
}
