<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class RequirePrivacyNotice
{
    private const ALLOWED = [
        'privacy.notice',
        'privacy.accept',
        'privacy.disagree',
        'account.password',
        'account.password.update',
        'account.security',
        'account.login_activity',
        'logout',
        'session.activity',
        'session.status',
        'mfa.enroll',
        'mfa.challenge',
        'mfa.enroll.verify',
        'mfa.challenge.verify',
        'mfa.recovery.verify',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user
            && ! $user->must_change_password
            && Schema::hasColumn('users', 'privacy_notice_required_at')
            && $user->privacy_notice_required_at !== null
            && Schema::hasColumn('users', 'privacy_notice_accepted_at')
            && $user->privacy_notice_accepted_at === null
            && ! $request->routeIs(self::ALLOWED)) {
            return redirect()->route('privacy.notice');
        }

        return $next($request);
    }
}
