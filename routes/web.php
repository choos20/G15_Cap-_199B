<?php

use App\Http\Controllers\AcademicCatalogController;
use App\Http\Controllers\ActivityCompletionController;
use App\Http\Controllers\ActivityCertificateController;
use App\Http\Controllers\ActivityDirectoryController;
use App\Http\Controllers\AnnouncementCenterController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AnnouncementDirectoryController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceRecordsController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CelpCoordinatorController;
use App\Http\Controllers\CelpHeadController;
use App\Http\Controllers\CelpSecretaryController;
use App\Http\Controllers\CelpStaffReportController;
use App\Http\Controllers\CsaComplianceController;
use App\Http\Controllers\CsaDirectorController;
use App\Http\Controllers\CsaReportController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\EvaluationResultsController;
use App\Http\Controllers\LoginActivityController;
use App\Http\Controllers\MobileNumberController;
use App\Http\Controllers\MfaController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NarrativeReportController;
use App\Http\Controllers\OrganizationDirectoryController;
use App\Http\Controllers\OrganizationReportController;
use App\Http\Controllers\OrgProfileController;
use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\ProjectArchiveController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectTrackingController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\StudentOrgController;
use App\Http\Controllers\SupportCenterController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\WorkflowAssignmentController;
use App\Http\Middleware\ExpireInactiveSession;
use App\Mail\AccountCreated;
use App\Mail\EmailVerificationOtp;
use App\Mail\PasswordResetOtp;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AccountProfileUpdater;
use App\Services\AuthenticationProtection;
use App\Services\LoginActivityRecorder;
use App\Services\LoginActivityAccess;
use App\Services\LoginCaptcha;
use App\Services\MfaService;
use App\Services\PasswordResetProtection;
use App\Services\WorkflowAssignmentService;
use App\Support\AcademicCatalog;
use App\Support\PasswordPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Whether $auth is allowed to activate/deactivate $target's account.
 * CELP Head is the system admin, so it can suspend any account regardless of
 * role — except its own, which would lock it out of the admin area with no way
 * back in. CSA Director stays scoped to the org accounts it oversees.
 */
if (! function_exists('can_manage_account_status')) {
    function can_manage_account_status(User $auth, User $target): bool
    {
        if ($auth->id === $target->id) {
            return false;
        }

        // The CELP Head is the system administrator: it may suspend any account,
        // including the student organizations only the CSA Director may create.
        // Creating an account and being able to suspend one are separate rights.
        if ($auth->role === 'celp_head') {
            return true;
        }

        return in_array($target->role, manageable_roles_for($auth), true);
    }
}

/**
 * Which roles each staff role may create.
 *
 * Per the CELP Head interview: CELP personnel (Head, CELP Coordinator, Secretary)
 * handle the participant and College/Department accounts. The CSA Director
 * and CELP Head may create Student Organization accounts. Only the CELP Head
 * creates other CELP staff.
 *
 * @return array<string, string> role slug => label shown on the create form
 */
if (! function_exists('creatable_roles_for')) {
    function creatable_roles_for(?User $auth): array
    {
        $participantAndCollege = [
            'participant' => 'Student, Employee or Alumni',
            'college_department' => 'College / Department',
        ];

        return match ($auth?->role) {
            'celp_head' => [
                'csa_director' => 'CSA Director',
                'coordinator' => 'CELP Coordinator',
                'celp_secretary' => 'CELP Secretary',
                'college_department' => 'College / Department',
                'student_org' => 'Student Organization',
                'participant' => 'Student, Employee or Alumni',
            ],
            'coordinator', 'celp_secretary' => $participantAndCollege,
            'csa_director' => ['student_org' => 'Student Organization'],
            default => [],
        };
    }
}

/**
 * Which roles each staff role may edit, deactivate and reactivate. Mirrors
 * creatable_roles_for so nobody can create an account they then can't manage.
 *
 * @return array<int, string>
 */
if (! function_exists('manageable_roles_for')) {
    function manageable_roles_for(?User $auth): array
    {
        return array_keys(creatable_roles_for($auth));
    }
}

/**
 * Whether $auth may open/save $target's profile. Kept beside the status rule so
 * the blade table and the routes ask the same question — when these two drifted
 * apart the UI rendered Edit links that 403'd on click.
 */
if (! function_exists('can_edit_account')) {
    function can_edit_account(User $auth, User $target): bool
    {
        if ($auth->id === $target->id || $auth->role === 'celp_head') {
            return true;
        }

        // The CSA Director edits only the organizations it registered; CELP staff
        // may edit any account in the roles they are responsible for.
        if ($auth->role === 'csa_director') {
            return $target->role === 'student_org' && $target->created_by === $auth->id;
        }

        return in_array($target->role, manageable_roles_for($auth), true);
    }
}

/**
 * Account-name and email changes are limited to the CELP Head and the CSA
 * Director managing student-organization accounts they created.
 */
if (! function_exists('can_change_account_identity')) {
    function can_change_account_identity(User $auth, User $target): bool
    {
        if ($auth->role === 'celp_head') {
            return true;
        }

        return $auth->role === 'csa_director'
            && $target->role === 'student_org'
            && $target->created_by === $auth->id;
    }
}

/**
 * Contact numbers may be entered by CELP staff and the CSA Director only when
 * they already have permission to edit the target account.
 */
if (! function_exists('can_change_contact_number')) {
    function can_change_contact_number(User $auth, User $target): bool
    {
        return in_array($auth->role, ['celp_head', 'coordinator', 'celp_secretary', 'csa_director'], true)
            && can_edit_account($auth, $target);
    }
}

defined('OTP_TTL_MINUTES') || define('OTP_TTL_MINUTES', 5);
defined('OTP_MAX_ATTEMPTS') || define('OTP_MAX_ATTEMPTS', 3);

/**
 * The dashboard a user belongs on.
 *
 * Every role has its own dashboard, but the mapping used to live only inside
 * the login route's if-chain — so every other redirect fell back to the generic
 * /dashboard page, which renders on the public login layout. One helper keeps
 * login and every post-action redirect agreeing.
 */
if (! function_exists('dashboard_route_for')) {
    function dashboard_route_for(?User $user): string
    {
        return match ($user?->role) {
            'celp_head' => 'celp.head.dashboard',
            'celp_secretary' => 'celp.secretary.dashboard',
            'coordinator' => 'celp.coordinator.dashboard',
            'csa_director' => 'csa.director.dashboard',
            'student_org', 'college_department' => 'student_org.dashboard',
            'participant' => 'participant.dashboard',
            default => 'dashboard',
        };
    }
}

/**
 * Domains an account created by CELP Head or CSA Director may use.
 *
 * Open by default: not everyone being registered has an institutional mailbox,
 * and rejecting a personal address would leave those people unable to be
 * enrolled at all. Typos are caught by the retyped confirmation field,
 * `email:rfc,dns`, and the first-sign-in OTP check.
 *
 * Restrict again in .env if a policy ever requires it:
 *     ACCOUNT_EMAIL_DOMAINS=hnu.edu.ph            (one domain)
 *     ACCOUNT_EMAIL_DOMAINS=hnu.edu.ph,gmail.com  (several)
 * Empty or `*` allows any domain, which is the default.
 */
if (! function_exists('allowed_account_email_domains')) {
    function allowed_account_email_domains(): array
    {
        $raw = trim((string) env('ACCOUNT_EMAIL_DOMAINS', ''));

        if ($raw === '' || $raw === '*') {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($d) => strtolower(trim($d)),
            explode(',', $raw)
        )));
    }
}

/**
 * Human-readable name for a role slug. Shared by the sidebar and any view that
 * needs to name a role, so "Administrator" is never hardcoded under a user who
 * isn't one.
 */
if (! function_exists('role_label')) {
    function role_label(?string $role): string
    {
        return [
            'celp_head' => 'System Administrator',
            'coordinator' => 'CELP Coordinator',
            'celp_secretary' => 'CELP Secretary',
            'csa_director' => 'CSA Director',
            'student_org' => 'Student Organization President',
            'college_department' => 'College / Department',
            'participant' => 'Participant',
        ][$role] ?? ucwords(str_replace('_', ' ', (string) $role));
    }
}

/**
 * Seconds remaining before an OTP expires, clamped at 0. Session values are
 * unserialized as Carbon, but a string is accepted too in case an old-format
 * session survives a deploy.
 */
if (! function_exists('otp_seconds_left')) {
    function otp_seconds_left($expiresAt): int
    {
        if (! $expiresAt) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds(Carbon::parse($expiresAt), false));
    }
}

/**
 * Generate a fresh 6-digit OTP for the given user, stash it in the session,
 * and email it. Shared by registration, login-gating, and the resend action
 * so all three stay in sync. Returns false (without throwing) if the email
 * couldn't be sent, so a transient SMTP hiccup never 500s a login attempt.
 */
if (! function_exists('issue_email_verification_otp')) {
    function issue_email_verification_otp(User $user): bool
    {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        session([
            'verify_user_id' => $user->id,
            'verify_email' => $user->email,
            'verify_otp' => $otp,
            'verify_otp_expires_at' => now()->addMinutes(OTP_TTL_MINUTES),
            'verify_otp_attempts' => 0,
        ]);

        try {
            Mail::to($user->email)->send(new EmailVerificationOtp($otp, $user->name));

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}

Route::get('/', function () {
    return view('home');
})->name('home');

Route::get('/developers', function () {
    return view('developers');
})->name('developers');

Route::get('/login', function () {
    return view('login');
})->name('login');

Route::get('/downloads/projectlink.apk', function () {
    $apkPath = public_path('downloads/projectlink.apk');

    abort_unless(is_file($apkPath), 404);

    return response()->download($apkPath, 'ProjectLink.apk', [
        'Content-Type' => 'application/vnd.android.package-archive',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
})->name('mobile.download');

Route::post('/login', function (Request $request) {
    $request->validate([
        'user' => 'required|string',
        'password' => ['required', 'string', 'max:'.PasswordPolicy::MAX_LENGTH],
        'remember' => ['nullable', 'boolean'],
    ], [
        'user.required' => 'Enter your username or email.',
        'password.required' => 'Enter your password.',
    ]);

    $protection = app(AuthenticationProtection::class);
    $identifier = trim((string) $request->input('user'));
    $identityField = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
    $account = User::where($identityField, $identifier)->first();
    $loginKey = $protection->loginKey($account ? 'account:'.$account->id : $identifier);
    $ipKey = 'auth-protection:ip:'.hash('sha256', (string) $request->ip());
    if ($remaining = $protection->remaining($loginKey)) {
        return back()->withErrors(['login' => AuthenticationProtection::cooldownMessage($remaining)])->onlyInput('user');
    }

    $captchaRequired = $protection->requiresCaptcha($loginKey) || RateLimiter::attempts($ipKey) >= 10;
    if ($captchaRequired && ! app(LoginCaptcha::class)->verify($request)) {
        $message = app(LoginCaptcha::class)->configured()
            ? 'Complete the security check before signing in.'
            : 'The security check is temporarily unavailable. Please contact an administrator.';

        return back()->with('captcha_required', true)->withErrors(['login' => $message])->onlyInput('user');
    }

    $credentials = filter_var($request->user, FILTER_VALIDATE_EMAIL)
        ? ['email' => $request->user, 'password' => $request->password]
        : ['username' => $request->user, 'password' => $request->password];

    if (! Auth::attempt($credentials, $request->boolean('remember'))) {
        $remaining = $protection->failed($loginKey);
        RateLimiter::hit($ipKey, 600);
        app(LoginActivityRecorder::class)->recordPasswordFailure($request, (string) $request->input('user'));

        return back()->with('captcha_required', $protection->requiresCaptcha($loginKey) || RateLimiter::attempts($ipKey) >= 10)
            ->withErrors(['login' => $remaining ? AuthenticationProtection::cooldownMessage($remaining) : 'Invalid username/email or password.'])->onlyInput('user');
    }

    $protection->clear($loginKey);

    $request->session()->regenerate();
    $request->session()->put(ExpireInactiveSession::SESSION_KEY, now()->timestamp);

    $user = Auth::user();
    $request->session()->forget(['mfa_verified_user_id', 'mfa_setup_secret']);
    if ($user && array_key_exists('is_active', $user->getAttributes()) && ! $user->is_active) {
        if ($user instanceof User) {
            app(LoginActivityRecorder::class)->recordBlocked(
                $request,
                $user,
                LoginActivityRecorder::INACTIVE_ACCOUNT,
                'inactive_account'
            );
        }

        Auth::logout();

        return back()->withErrors(['login' => 'Your account is deactivated.']);
    }

    if ($user && ! $user->email_verified_at) {
        if ($user instanceof User) {
            app(LoginActivityRecorder::class)->recordBlocked(
                $request,
                $user,
                LoginActivityRecorder::EMAIL_UNVERIFIED,
                'email_unverified'
            );
        }

        Auth::logout();
        $sent = issue_email_verification_otp($user);
        $status = $sent
            ? "Your email isn't verified yet. We sent a new code to {$user->email} — enter it below to continue."
            : "Your email isn't verified yet, and we couldn't send a code right now. Use \"Resend code\" below in a moment.";

        return redirect()->route('verify_email')->with('status', $status);
    }

    if (MfaService::isProtectedUser($user)) {
        $mfaRoute = MfaService::isEnabled($user)
            ? 'mfa.challenge'
            : 'mfa.enroll';

        return redirect()->route($mfaRoute);
    }

    if (MfaService::isEnabled($user)) {
        return redirect()->route('mfa.challenge');
    }

    if ($user instanceof User) {
        app(LoginActivityRecorder::class)->recordSuccess($request, $user);
    }

    return redirect()->route(dashboard_route_for($user));
})->middleware('throttle:login')->name('login.submit');

Route::get('/session/status', function (Request $request) {
    return response()->json(['authenticated' => (bool) $request->user()]);
})->name('session.status');

Route::middleware('auth')->prefix('calendar')->name('calendar.')->group(function () {
    Route::post('/theme', [\App\Http\Controllers\CalendarThemeController::class, 'update'])->name('theme.update');
    Route::get('/theme/photo', [\App\Http\Controllers\CalendarThemeController::class, 'photo'])->name('theme.photo');
    Route::get('/', [CalendarController::class, 'index'])->name('index');
    Route::get('/entries', [CalendarController::class, 'entries'])->name('entries');
    Route::get('/summary', [CalendarController::class, 'summary'])->name('summary');
    Route::post('/entries', [CalendarController::class, 'store'])->middleware('throttle:60,1')->name('store');
    Route::put('/entries/{entry}', [CalendarController::class, 'update'])->whereNumber('entry')->name('update');
    Route::delete('/entries/{entry}', [CalendarController::class, 'destroy'])->whereNumber('entry')->name('destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/workflow-assignments', [WorkflowAssignmentController::class, 'index'])->name('workflow-assignments.index');
    Route::post('/workflow-assignments/{stage}', [WorkflowAssignmentController::class, 'update'])
        ->where('stage', 'celp_secretary|coordinator|celp_head|csa_director')
        ->name('workflow-assignments.update');

    Route::post('/session/activity', function (Request $request) {
        return response()->json(['lastActivity' => $request->session()->get(ExpireInactiveSession::SESSION_KEY)]);
    })->name('session.activity');
    Route::get('/mfa/enroll', [MfaController::class, 'showEnrollment'])
        ->name('mfa.enroll');
    Route::post('/mfa/enroll', [MfaController::class, 'enroll'])
        ->middleware('throttle:6,1')
        ->name('mfa.enroll.verify');
    Route::get('/mfa/challenge', [MfaController::class, 'showChallenge'])
        ->name('mfa.challenge');
    Route::post('/mfa/challenge', [MfaController::class, 'challenge'])
        ->middleware('throttle:6,1')
        ->name('mfa.challenge.verify');
    Route::post('/mfa/recovery', [MfaController::class, 'recovery'])
        ->middleware('throttle:6,1')
        ->name('mfa.recovery.verify');
});

Route::get('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->name('logout');

/**
 * Generic dashboard. Kept as a permanent alias so old bookmarks and any stray
 * redirect land on the caller's real dashboard instead of a bare fallback page.
 */
Route::get('/dashboard', function (Request $request) {
    $target = dashboard_route_for($request->user());

    // Guard against redirecting to ourselves if a role has no dashboard.
    if ($target === 'dashboard') {
        return view('dashboard');
    }

    return redirect()->route($target);
})->middleware('auth')->name('dashboard');

Route::get('/celp-head', [CelpHeadController::class, 'index'])
    ->middleware('auth')
    ->name('celp.head.dashboard');

Route::get('/celp-secretary', [CelpSecretaryController::class, 'index'])
    ->middleware('auth')
    ->name('celp.secretary.dashboard');

Route::get('/celp-coordinator', [CelpCoordinatorController::class, 'index'])
    ->middleware('auth')
    ->name('celp.coordinator.dashboard');

Route::get('/csa-director', [CsaDirectorController::class, 'index'])
    ->middleware('auth')
    ->name('csa.director.dashboard');

Route::get('/student-org', [StudentOrgController::class, 'index'])
    ->middleware('auth')
    ->name('student_org.dashboard');

Route::get('/student-org/dashboard/proposal-records', [StudentOrgController::class, 'dashboardProposalRecords'])
    ->middleware('auth')
    ->name('student_org.dashboard.proposal_records');

Route::get('/student-org/proposals', [StudentOrgController::class, 'proposals'])
    ->middleware('auth')
    ->name('student_org.proposals');

Route::get('/student-org/csa-compliance', [StudentOrgController::class, 'csaCompliance'])
    ->middleware('auth')
    ->name('student_org.csa_compliance');

Route::post('/student-org/projects/{project}/archive', [ProjectArchiveController::class, 'store'])
    ->middleware('auth')
    ->name('student_org.projects.archive');

Route::post('/student-org/projects/{project}/restore', [ProjectArchiveController::class, 'restore'])
    ->middleware('auth')
    ->withTrashed()
    ->name('student_org.projects.restore');

Route::get('/student-org/announcements', [AnnouncementController::class, 'index'])
    ->middleware('auth')
    ->name('student_org.announcements');

Route::get('/student-org/activities', [AnnouncementController::class, 'activities'])
    ->middleware('auth')
    ->name('student_org.activities');

Route::post('/student-org/announcements', [AnnouncementController::class, 'store'])
    ->middleware('auth')
    ->name('student_org.announcements.store');

Route::get('/student-org/announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])
    ->middleware('auth')
    ->name('student_org.announcements.edit');

Route::put('/student-org/announcements/{announcement}', [AnnouncementController::class, 'update'])
    ->middleware('auth')
    ->name('student_org.announcements.update');

Route::patch('/student-org/announcements/{announcement}/status', [AnnouncementController::class, 'updateStatus'])
    ->middleware('auth')
    ->name('student_org.announcements.status');

Route::get('/student-org/announcements/{announcement}', [AnnouncementController::class, 'show'])
    ->middleware('auth')
    ->name('student_org.announcements.show');

Route::middleware('auth')->controller(ActivityCertificateController::class)->group(function () {
    Route::get('/student-org/announcements/{announcement}/certificates', 'initiator')->name('student_org.certificates.index');
    Route::post('/student-org/announcements/{announcement}/certificates/issue', 'issue')->name('student_org.certificates.issue');
    Route::post('/student-org/announcements/{announcement}/certificates/replace', 'replace')->name('student_org.certificates.replace');
    Route::get('/student-org/certificate-corrections/{correction}', 'reviewCorrection')->whereNumber('correction')->name('student_org.certificates.correction');
    Route::post('/student-org/certificate-corrections/{correction}/approve', 'approveCorrection')->whereNumber('correction')->name('student_org.certificates.correction.approve');
    Route::post('/student-org/certificate-corrections/{correction}/reject', 'rejectCorrection')->whereNumber('correction')->name('student_org.certificates.correction.reject');
    Route::get('/student-org/certificates/{certificate}/preview', 'preview')->whereNumber('certificate')->name('student_org.certificates.preview');

    Route::get('/participant/certificates', 'participantIndex')->name('participant.certificates');
    Route::get('/participant/certificates/{certificate}/preview', 'preview')->whereNumber('certificate')->name('participant.certificates.preview');
    Route::get('/participant/certificates/{certificate}/download', 'download')->whereNumber('certificate')->name('participant.certificates.download');
    Route::post('/participant/certificates/{certificate}/correction', 'requestCorrection')->whereNumber('certificate')->name('participant.certificates.correction.store');
});

Route::delete('/student-org/announcements/{announcement}/attachments/{attachment}', [AnnouncementController::class, 'destroyAttachment'])
    ->middleware('auth')
    ->name('student_org.announcements.attachments.destroy');

Route::delete('/student-org/announcements/{announcement}', [AnnouncementController::class, 'destroy'])
    ->middleware('auth')
    ->name('student_org.announcements.destroy');

Route::get('/celp-secretary/announcements', [AnnouncementController::class, 'secretaryIndex'])
    ->middleware('auth')
    ->name('celp.secretary.announcements');

Route::post('/celp-secretary/announcements', [AnnouncementController::class, 'secretaryStore'])
    ->middleware('auth')
    ->name('celp.secretary.announcements.store');

Route::get('/celp-secretary/announcements/{announcement}', [AnnouncementController::class, 'secretaryShow'])
    ->middleware('auth')
    ->name('celp.secretary.announcements.show');

Route::delete('/celp-secretary/announcements/{announcement}', [AnnouncementController::class, 'secretaryDestroy'])
    ->middleware('auth')
    ->name('celp.secretary.announcements.destroy');

Route::get('/student-org/volunteers', [StudentOrgController::class, 'volunteers'])
    ->middleware('auth')
    ->name('student_org.volunteers');

Route::get('/student-org/volunteers/{announcement}', [StudentOrgController::class, 'showVolunteerApplications'])
    ->middleware('auth')
    ->name('student_org.volunteers.show');

Route::post('/student-org/volunteers/applications/{application}/approve', [StudentOrgController::class, 'approveVolunteer'])
    ->middleware('auth')
    ->name('student_org.volunteers.approve');

Route::post('/student-org/volunteers/applications/{application}/decline', [StudentOrgController::class, 'declineVolunteer'])
    ->middleware('auth')
    ->name('student_org.volunteers.decline');

Route::get('/participant', [ParticipantController::class, 'dashboard'])
    ->middleware('auth')
    ->name('participant.dashboard');

Route::get('/participant/activities', [ParticipantController::class, 'feed'])
    ->middleware('auth')
    ->name('participant.activities');

Route::get('/participant/saved', [ParticipantController::class, 'feed'])
    ->middleware('auth')
    ->name('participant.saved');

Route::post('/participant/activities/{announcement}/save', [ParticipantController::class, 'saveActivity'])
    ->middleware('auth')
    ->name('participant.activities.save');

Route::delete('/participant/activities/{announcement}/save', [ParticipantController::class, 'unsaveActivity'])
    ->middleware('auth')
    ->name('participant.activities.unsave');

Route::get('/participant/activities/{announcement}/attachments/{attachment}/preview/content', [ParticipantController::class, 'previewActivityAttachmentContent'])
    ->middleware('auth')
    ->name('participant.activities.attachments.preview.content');

Route::get('/participant/activities/{announcement}/attachments/{attachment}/download', [ParticipantController::class, 'downloadActivityAttachment'])
    ->middleware('auth')
    ->name('participant.activities.attachments.download');

Route::get('/participant/activities/{announcement}', [ParticipantController::class, 'show'])
    ->middleware('auth')
    ->name('participant.activities.show');

Route::post('/participant/activities/{announcement}/apply', [ParticipantController::class, 'apply'])
    ->middleware('auth')
    ->name('participant.activities.apply');

Route::get('/participant/applications', [ParticipantController::class, 'myApplications'])
    ->middleware('auth')
    ->name('participant.applications');

Route::get('/participant/attendance', [ParticipantController::class, 'attendanceHistory'])
    ->middleware('auth')
    ->name('participant.attendance');

Route::post('/participant/applications/{application}/withdraw', [ParticipantController::class, 'withdraw'])
    ->middleware('auth')
    ->name('participant.applications.withdraw');

Route::get('/participant/scanner', [ParticipantController::class, 'scanner'])
    ->middleware('auth')
    ->name('participant.scanner');

Route::get('/participant/scanner/resolve', [ParticipantController::class, 'resolveScan'])
    ->middleware('auth')
    ->name('participant.scanner.resolve');

Route::get('/volunteer-applications/documents/{attachment}', [ParticipantController::class, 'downloadDocument'])
    ->middleware('auth')
    ->name('volunteer_applications.documents.download');

Route::get('/volunteer-applications/documents/{attachment}/preview', [ParticipantController::class, 'viewDocument'])
    ->middleware('auth')
    ->name('volunteer_applications.documents.view');

Route::get('/volunteer-applications/documents/{attachment}/preview/content', [ParticipantController::class, 'documentContent'])
    ->middleware('auth')
    ->name('volunteer_applications.documents.content');

Route::get('/student-org/attendance', [AttendanceController::class, 'index'])
    ->middleware('auth')
    ->name('student_org.attendance');

Route::post('/student-org/attendance', [AttendanceController::class, 'store'])
    ->middleware('auth')
    ->name('student_org.attendance.store');

Route::post('/student-org/attendance/{attendanceSession}/regenerate', [AttendanceController::class, 'regenerate'])
    ->middleware(['auth', 'throttle:30,1'])
    ->name('student_org.attendance.regenerate');

Route::post('/student-org/attendance/{attendanceSession}/close', [AttendanceController::class, 'close'])
    ->middleware('auth')
    ->name('student_org.attendance.close');

Route::post('/student-org/attendance/{attendanceSession}/reopen', [AttendanceController::class, 'reopen'])
    ->middleware(['auth', 'throttle:30,1'])
    ->name('student_org.attendance.reopen');

Route::get('/student-org/attendance/{attendanceSession}/records', [AttendanceController::class, 'records'])
    ->middleware('auth')
    ->name('student_org.attendance.records');

Route::get('/student-org/attendance/{attendanceSession}/csv-template', [AttendanceController::class, 'downloadAttendanceCsv'])
    ->middleware('auth')
    ->name('student_org.attendance.csv-template');

Route::get('/student-org/attendance/{attendanceSession}/signature-sheet', [AttendanceController::class, 'downloadSignatureSheet'])
    ->middleware('auth')
    ->name('student_org.attendance.signature-sheet');

Route::get('/student-org/attendance/{attendanceSession}/import', [AttendanceController::class, 'attendanceImport'])
    ->middleware('auth')
    ->name('student_org.attendance.import');

Route::post('/student-org/attendance/{attendanceSession}/import/preview', [AttendanceController::class, 'previewAttendanceImport'])
    ->middleware('auth')
    ->name('student_org.attendance.preview');

Route::post('/student-org/attendance/{attendanceSession}/import/confirm', [AttendanceController::class, 'confirmAttendanceImport'])
    ->middleware('auth')
    ->name('student_org.attendance.confirm');

Route::get('/attendance/scan/{token}', [AttendanceController::class, 'scanView'])
    ->middleware('auth')
    ->name('attendance.scan.view');

Route::post('/attendance/scan/{token}', [AttendanceController::class, 'scan'])
    ->middleware(['auth', 'throttle:60,1'])
    ->name('attendance.scan.submit');

/*
 | Beneficiary evaluations. The list keeps the student_org.evaluations name
 | because the sidebar already points at it; access inside the controller is
 | wider than the name suggests — initiators encode their own activities,
 | CELP and CSA staff read every summary.
 */
Route::middleware('auth')->group(function () {
    Route::get('/evaluations', [EvaluationController::class, 'index'])
        ->name('student_org.evaluations');

    Route::get('/evaluations/{announcement}/encode', [EvaluationController::class, 'encode'])
        ->name('evaluations.encode');

    Route::post('/evaluations/{announcement}/responses', [EvaluationController::class, 'storeResponse'])
        ->name('evaluations.responses.store');

    Route::put('/evaluations/{announcement}/responses/{response}', [EvaluationController::class, 'updateResponse'])
        ->name('evaluations.responses.update');

    Route::post('/evaluations/{announcement}/questions', [EvaluationController::class, 'storeQuestion'])
        ->name('evaluations.questions.store');

    Route::put('/evaluations/{announcement}/questions/{question}', [EvaluationController::class, 'updateQuestion'])
        ->name('evaluations.questions.update');

    Route::delete('/evaluations/{announcement}/questions/{question}', [EvaluationController::class, 'destroyQuestion'])
        ->name('evaluations.questions.destroy');

    Route::post('/evaluations/{announcement}/criteria', [EvaluationController::class, 'updateCriteria'])
        ->name('evaluations.criteria.update');

    Route::post('/evaluations/{announcement}/target', [EvaluationController::class, 'updateTarget'])
        ->name('evaluations.target');

    Route::post('/evaluations/{announcement}/paper-counts', [EvaluationController::class, 'updatePaperCounts'])
        ->name('evaluations.paper-counts');

    Route::post('/evaluations/{announcement}/finish', [EvaluationController::class, 'finish'])
        ->name('evaluations.finish');

    Route::post('/evaluations/{announcement}/reopen', [EvaluationController::class, 'reopen'])
        ->name('evaluations.reopen');

    Route::post('/evaluations/{announcement}/reopen-decision', [EvaluationController::class, 'decideReopen'])
        ->name('evaluations.reopen_decision');
    Route::post('/evaluations/{announcement}/reopen-completed', [EvaluationController::class, 'reopenCompleted'])
        ->name('evaluations.reopen_completed');
    Route::post('/evaluations/{announcement}/forms', [EvaluationController::class, 'manageForms'])
        ->name('evaluations.forms.manage');

    Route::post('/evaluations/{announcement}/return-for-correction', [EvaluationController::class, 'returnForCorrection'])
        ->name('evaluations.return_for_correction');
    Route::post('/evaluations/{announcement}/complete', [EvaluationController::class, 'complete'])
        ->name('evaluations.complete');

    Route::get('/evaluations/{announcement}/summary', [EvaluationController::class, 'summary'])
        ->name('evaluations.summary');

    Route::get('/evaluation-responses/{response}/evidence', [EvaluationController::class, 'evidence'])
        ->whereNumber('response')
        ->name('evaluations.responses.evidence');
});

Route::controller(OrganizationReportController::class)
    ->prefix('/student-org/reports')
    ->middleware('auth')
    ->group(function () {
        Route::get('/', 'index')->name('student_org.reports');
        Route::get('/{report}', 'show')->name('student_org.reports.show');
    });

Route::get('/student-org/notifications', [StudentOrgController::class, 'notifications'])
    ->middleware('auth')
    ->name('student_org.notifications');

/**
 * About Us — the organization profile a student org / college / department
 * owns and edits. Read-only viewing for other roles comes separately.
 */
Route::middleware('auth')->controller(OrgProfileController::class)->group(function () {
    Route::get('/student-org/about', 'edit')->name('org.about.edit');
    Route::post('/student-org/about', 'update')->name('org.about.update');
    Route::post('/student-org/about/contact', 'updateContact')->name('org.about.contact');
    Route::delete('/student-org/about/logo', 'removeLogo')->name('org.about.logo.remove');

    Route::get('/student-org/about/officers/{officer}/avatar', 'showOfficerAvatar')->name('org.about.officers.avatar.show');
    Route::post('/student-org/about/officers', 'storeOfficer')->name('org.about.officers.store');
    Route::post('/student-org/about/officers/{officer}', 'updateOfficer')->name('org.about.officers.update');
    Route::post('/student-org/about/officers/{officer}/avatar', 'updateOfficerAvatar')->name('org.about.officers.avatar.update');
    Route::delete('/student-org/about/officers/{officer}/avatar', 'removeOfficerAvatar')->name('org.about.officers.avatar.remove');
    Route::post('/student-org/about/officers/{officer}/move', 'moveOfficer')->name('org.about.officers.move');
    Route::delete('/student-org/about/officers/{officer}', 'destroyOfficer')->name('org.about.officers.destroy');
});

/*
 * Voluntary self-registration was removed on the CELP Head's instruction:
 * Student, Employee, Alumni and College/Department accounts are created by CELP
 * personnel, and Student Organization accounts by the CSA Director. The old
 * /register endpoints are gone rather than hidden, so a bookmarked or shared
 * link cannot be used to slip an unvetted account into the system.
 */

Route::get('/verify-email', function () {
    if (! session('verify_user_id')) {
        return redirect()->route('login')->withErrors('Please log in or register first.');
    }

    return view('verify_email', [
        'secondsLeft' => otp_seconds_left(session('verify_otp_expires_at')),
        'attemptsLeft' => OTP_MAX_ATTEMPTS - (int) session('verify_otp_attempts', 0),
        'maxAttempts' => OTP_MAX_ATTEMPTS,
    ]);
})->name('verify_email');

Route::post('/verify-email', function (Request $request) {
    $request->validate([
        'otp' => 'required|string',
    ]);

    $userId = session('verify_user_id');
    if (! $userId || ! session('verify_otp') || ! session('verify_otp_expires_at')) {
        return redirect()->route('login')->withErrors('Verification session expired. Please log in again.');
    }

    if (now()->greaterThan(session('verify_otp_expires_at'))) {
        session()->forget(['verify_user_id', 'verify_email', 'verify_otp', 'verify_otp_expires_at', 'verify_otp_attempts']);

        return redirect()->route('login')->withErrors('Verification code expired. Please log in again to request a new one.');
    }

    if ($request->otp !== session('verify_otp')) {
        $attempts = (int) session('verify_otp_attempts', 0) + 1;

        if ($attempts >= OTP_MAX_ATTEMPTS) {
            session()->forget(['verify_user_id', 'verify_email', 'verify_otp', 'verify_otp_expires_at', 'verify_otp_attempts']);

            return redirect()->route('login')->withErrors('Too many incorrect codes. Please log in again to request a new one.');
        }

        session(['verify_otp_attempts' => $attempts]);
        $left = OTP_MAX_ATTEMPTS - $attempts;

        return redirect()->route('verify_email')->withErrors([
            'otp' => "Invalid code. {$left} attempt".($left === 1 ? '' : 's').' remaining.',
        ]);
    }

    $user = User::find($userId);
    if (! $user) {
        return redirect()->route('login')->withErrors('Account not found.');
    }

    if (session('verify_email') !== $user->email) {
        session()->forget(['verify_user_id', 'verify_email', 'verify_otp', 'verify_otp_expires_at', 'verify_otp_attempts']);

        return redirect()->route('login')->withErrors(
            'The account email changed after this code was sent. Please log in again to receive a code at the current address.'
        );
    }

    $user->email_verified_at = now();
    $user->save();

    session()->forget(['verify_user_id', 'verify_email', 'verify_otp', 'verify_otp_expires_at', 'verify_otp_attempts']);

    return redirect()->route('login')->with('status', 'Email verified! You can now log in.');
})->name('verify_email.submit');

Route::post('/verify-email/resend', function (Request $request) {
    $userId = session('verify_user_id');
    if (! $userId) {
        return redirect()->route('login')->withErrors('Verification session expired. Please log in again.');
    }

    $user = User::find($userId);
    if (! $user) {
        return redirect()->route('login')->withErrors('Account not found.');
    }

    $sent = issue_email_verification_otp($user);

    $status = $sent
        ? "A new code was sent to {$user->email}."
        : "We couldn't send a code right now. Please try again in a moment.";

    return redirect()->route('verify_email')->with('status', $status);
})->name('verify_email.resend');

Route::get('/password/forgot', function (Request $request, PasswordResetProtection $protection) {
    $email = session('reset_lockout_email') ?: old('email');
    $key = filled($email) ? $protection->key((string) $email, $request) : null;

    return view('forgot_pass', [
        'resetLockoutSeconds' => $key ? $protection->lockoutRemaining($key) : 0,
        'resetResendSeconds' => $key ? $protection->resendRemaining($key) : 0,
    ]);
})->name('password.request');

Route::post('/password/forgot', function (Request $request, PasswordResetProtection $protection) {
    $request->validate([
        'email' => ['required', 'email:rfc,dns', 'exists:users,email'],
    ], [
        'email.email' => 'Please enter a valid email address.',
        'email.dns' => 'That email domain cannot receive mail. Check the spelling and try again.',
    ]);

    $user = User::where('email', $request->email)->first();
    $protectionKey = $protection->key($user->email, $request);

    if (($lockedFor = $protection->lockoutRemaining($protectionKey)) > 0) {
        return redirect()->route('password.request')
            ->withInput(['email' => $user->email])
            ->withErrors(PasswordResetProtection::cooldownMessage($lockedFor));
    }

    if (($cooldownFor = $protection->resendRemaining($protectionKey)) > 0) {
        return redirect()->route('password.request')
            ->withInput(['email' => $user->email])
            ->withErrors('Please wait before requesting another OTP.');
    }

    $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    session([
        'reset_user_id' => $user->id,
        'reset_email' => $user->email,
        'reset_otp' => $otp,
        'reset_otp_expires_at' => now()->addMinutes(OTP_TTL_MINUTES),
        'reset_otp_attempts' => 0,
        'otp_verified' => false,
    ]);
    session()->forget('reset_lockout_email');

    Mail::to($user->email)->send(new PasswordResetOtp($otp, $user->name));
    $protection->markIssued($protectionKey);

    return redirect()->route('password.verify')->with('status', "OTP sent to {$user->email}. Please check your inbox.");
})->name('password.request.submit');

Route::get('/password/verify', function () {
    if (! session('reset_user_id')) {
        return redirect()->route('password.request')->withErrors('Please start password recovery first.');
    }

    return view('verify_otp', [
        'secondsLeft' => otp_seconds_left(session('reset_otp_expires_at')),
        'attemptsLeft' => OTP_MAX_ATTEMPTS - (int) session('reset_otp_attempts', 0),
        'maxAttempts' => OTP_MAX_ATTEMPTS,
    ]);
})->name('password.verify');

Route::post('/password/verify', function (Request $request, PasswordResetProtection $protection) {
    $request->validate([
        'otp' => 'required|string',
    ]);

    if (! session('reset_user_id') || ! session('reset_otp') || ! session('reset_otp_expires_at')) {
        return redirect()->route('password.request')->withErrors('Password reset flow expired.');
    }

    $protectionKey = $protection->key((string) session('reset_email'), $request);
    if (($lockedFor = $protection->lockoutRemaining($protectionKey)) > 0) {
        $email = session('reset_email');
        session()->forget(['reset_user_id', 'reset_email', 'reset_otp', 'reset_otp_expires_at', 'reset_otp_attempts', 'otp_verified']);
        session(['reset_lockout_email' => $email]);

        return redirect()->route('password.request')
            ->withInput(['email' => $email])
            ->withErrors(PasswordResetProtection::cooldownMessage($lockedFor));
    }

    if (now()->greaterThan(session('reset_otp_expires_at'))) {
        session()->forget(['reset_user_id', 'reset_email', 'reset_otp', 'reset_otp_expires_at', 'reset_otp_attempts', 'otp_verified']);

        return redirect()->route('password.request')->withErrors('OTP expired. Request a new code.');
    }

    if ($request->otp !== session('reset_otp')) {
        $attempts = (int) session('reset_otp_attempts', 0) + 1;
        $lockoutFor = $protection->recordFailure($protectionKey);

        if ($attempts >= OTP_MAX_ATTEMPTS || $lockoutFor > 0) {
            $email = session('reset_email');
            session()->forget(['reset_user_id', 'reset_email', 'reset_otp', 'reset_otp_expires_at', 'reset_otp_attempts', 'otp_verified']);
            session(['reset_lockout_email' => $email]);

            return redirect()->route('password.request')
                ->withInput(['email' => $email])
                ->withErrors(PasswordResetProtection::cooldownMessage(max($lockoutFor, 300)));
        }

        session(['reset_otp_attempts' => $attempts]);
        $left = OTP_MAX_ATTEMPTS - $attempts;

        return redirect()->route('password.verify')->withErrors([
            'otp' => "Invalid OTP. {$left} attempt".($left === 1 ? '' : 's').' remaining.',
        ]);
    }

    $protection->clear($protectionKey);
    session()->forget('reset_lockout_email');
    session(['otp_verified' => true]);

    return redirect()->route('password.reset')->with('status', 'OTP verified. You may reset your password now.');
})->name('password.verify.submit');

Route::get('/password/reset', function () {
    if (! session('reset_user_id') || ! session('otp_verified')) {
        return redirect()->route('password.request');
    }

    return view('reset_pass');
})->name('password.reset');

Route::post('/password/reset', function (Request $request) {
    $request->validate([
        'password' => PasswordPolicy::rules(),
    ], PasswordPolicy::messages());

    $userId = session('reset_user_id');
    if (! $userId) {
        return redirect()->route('password.request')->withErrors('Reset session expired.');
    }

    $user = User::find($userId);
    if (! $user) {
        return redirect()->route('password.request')->withErrors('User not found.');
    }

    $user->password = Hash::make($request->password);
    $user->save();

    session()->forget(['reset_user_id', 'reset_email', 'reset_otp', 'reset_otp_expires_at', 'reset_otp_attempts', 'otp_verified', 'reset_lockout_email']);

    return redirect()->route('login')->with('status', 'Password updated successfully. You may now log in.');
})->name('password.reset.submit');

Route::middleware('auth')->group(function () {
    Route::get('/users/create', function (Request $request) {
        $user = auth()->user();

        $allowedRoles = creatable_roles_for($user);

        if (empty($allowedRoles)) {
            abort(403, 'You are not authorized to create accounts.');
        }

        return view('create_user', [
            'allowedRoles' => $allowedRoles,
            'academicChoices' => app(AcademicCatalog::class)->choices(),
        ]);
    })->name('users.create');

    Route::get('/academic-catalog', [AcademicCatalogController::class, 'index'])->name('academic-catalog.index');
    Route::get('/academic-catalog/archived', [AcademicCatalogController::class, 'archived'])->name('academic-catalog.archived');
    Route::get('/academic-catalog/departments/{id}/logo', [AcademicCatalogController::class, 'showLogo'])->whereNumber('id')->name('academic-catalog.logo.show');
    Route::post('/academic-catalog/departments/{id}/logo', [AcademicCatalogController::class, 'updateLogo'])->whereNumber('id')->name('academic-catalog.logo.update');
    Route::delete('/academic-catalog/departments/{id}/logo', [AcademicCatalogController::class, 'destroyLogo'])->whereNumber('id')->name('academic-catalog.logo.destroy');
    Route::post('/academic-catalog/{kind}', [AcademicCatalogController::class, 'store'])->name('academic-catalog.store');
    Route::put('/academic-catalog/{kind}/{id}', [AcademicCatalogController::class, 'update'])->whereNumber('id')->name('academic-catalog.update');
    Route::delete('/academic-catalog/{kind}/{id}', [AcademicCatalogController::class, 'destroy'])->whereNumber('id')->name('academic-catalog.destroy');

    Route::get('/users', function (Request $request) {
        $user = $request->user();

        if ($user->role === 'celp_head') {
            // The system administrator sees every account.
            $users = User::with('creator')->get();
        } elseif ($manageable = manageable_roles_for($user)) {
            $users = User::with('creator')->whereIn('role', $manageable)->get();
        } else {
            abort(403, 'Not allowed');
        }

        return view('users.index', [
            'users' => $users,
            'workflowAssignments' => app(WorkflowAssignmentService::class)->rows(),
        ]);
    })->name('users.index');

    Route::get('/users/{user}/edit', function (Request $request, User $user) {
        if (! can_edit_account($request->user(), $user)) {
            abort(403, 'Not allowed');
        }

        return view('users.edit', [
            'user' => $user,
            'canChangeEmail' => can_change_account_identity($request->user(), $user),
            'canChangeName' => can_change_account_identity($request->user(), $user),
            'canChangeContactNumber' => can_change_contact_number($request->user(), $user),
            'canEditAcademics' => AcademicCatalog::canManage($request->user()),
            'academicChoices' => $user->role === 'participant' ? app(AcademicCatalog::class)->choices($user) : null,
            'workflowAssignment' => app(WorkflowAssignmentService::class)->assignmentForUser($user),
        ]);
    })->name('users.edit');

    Route::post('/users/{user}/update', function (Request $request, User $user) {
        if (! can_edit_account($request->user(), $user)) {
            abort(403, 'Not allowed');
        }

        return app(AccountProfileUpdater::class)->update($request, $user);
    })->name('users.update');

    Route::post('/users/{user}/deactivate', function (Request $request, User $user) {
        if (! can_manage_account_status($request->user(), $user)) {
            abort(403, 'Not allowed');
        }

        if (! app(WorkflowAssignmentService::class)->deactivateIfUnassigned($user)) {
            return redirect()->route('users.index')->with('error', 'Reassign this workflow stage before deactivating its current reviewer.');
        }

        AuditLog::record(
            'account.deactivated',
            "Deactivated the {$user->role} account for {$user->name}.",
            $user,
            ['email' => $user->email, 'role' => $user->role]
        );

        return redirect()->route('users.index')->with('status', 'Account deactivated successfully.');
    })->name('users.deactivate');

    Route::post('/users/{user}/activate', function (Request $request, User $user) {
        if (! can_manage_account_status($request->user(), $user)) {
            abort(403, 'Not allowed');
        }

        $user->is_active = true;
        $user->save();

        AuditLog::record(
            'account.reactivated',
            "Reactivated the {$user->role} account for {$user->name}.",
            $user,
            ['email' => $user->email, 'role' => $user->role]
        );

        return redirect()->route('users.index')->with('status', 'Account activated successfully.');
    })->name('users.activate');

    /**
     * Audit trail. Read-only by design — there is no edit or delete route, so the
     * record can't be quietly rewritten from inside the app.
     */
    Route::get('/audit-log', function (Request $request) {
        if ($request->user()->role !== 'celp_head') {
            abort(403, 'Not allowed');
        }

        $allowedScopes = ['account', 'project', 'workflow', 'other'];
        $roleOptions = LoginActivityAccess::ALL_ROLES;
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'scope' => ['nullable', Rule::in($allowedScopes)],
            'role' => ['nullable', Rule::in($roleOptions)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => array_merge(['nullable', 'date_format:Y-m-d'], $request->filled('from') ? ['after_or_equal:from'] : []),
        ], [
            'to.after_or_equal' => 'The To date must be on or after the From date.',
        ]);
        $scope = $filters['scope'] ?? null;
        $term = trim($filters['q'] ?? '');
        $role = $filters['role'] ?? '';
        $from = $filters['from'] ?? '';
        $to = $filters['to'] ?? '';

        $entries = AuditLog::query()
            ->with('actor')
            ->when($role !== '', fn ($query) => $query->where('actor_role', $role))
            ->when($from !== '', fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to !== '', fn ($query) => $query->whereDate('created_at', '<=', $to))
            ->when($scope, function ($q) use ($scope) {
                if ($scope === 'other') {
                    $q->where(function ($inner) {
                        $inner->where('action', 'not like', 'account.%')
                            ->where('action', 'not like', 'project.%')
                            ->where('action', 'not like', 'workflow.%');
                    });

                    return;
                }

                $q->where('action', 'like', $scope.'.%');
            })
            ->when($term !== '', function ($q) use ($term) {
                $needle = '%'.mb_strtolower($term).'%';
                $q->where(function ($inner) use ($needle) {
                    $inner->whereRaw('LOWER(summary) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(action) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(actor_name) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(COALESCE(subject_label, \'\')) LIKE ?', [$needle]);
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $totalEntries = AuditLog::count();
        $scopeCounts = [
            'account' => AuditLog::where('action', 'like', 'account.%')->count(),
            'project' => AuditLog::where('action', 'like', 'project.%')->count(),
            'workflow' => AuditLog::where('action', 'like', 'workflow.%')->count(),
        ];
        $scopeCounts['other'] = max(0, $totalEntries - array_sum($scopeCounts));

        return view('CELP.head.audit.index', [
            'entries' => $entries,
            'scope' => $scope,
            'term' => $term,
            'scopeCounts' => $scopeCounts,
            'totalEntries' => $totalEntries,
            'roleOptions' => $roleOptions,
            'role' => $role,
            'from' => $from,
            'to' => $to,
        ]);
    })->name('audit.index');

    /**
     * Issue a fresh temporary password and email it.
     *
     * The recovery path for a credential email that never arrived. Since the
     * creator no longer chooses (or sees) the password, without this a bounced
     * email would leave the account permanently unreachable.
     */
    Route::post('/users/{user}/reset-password', function (Request $request, User $user) {
        if (! can_edit_account($request->user(), $user)) {
            abort(403, 'Not allowed');
        }

        $plainPassword = Str::password(8, symbols: false);
        $user->password = Hash::make($plainPassword);
        $user->must_change_password = true;
        $user->save();

        AuditLog::record(
            'account.password_reset',
            "Issued a new temporary password for {$user->name}.",
            $user,
            ['email' => $user->email, 'role' => $user->role]
        );

        try {
            Mail::to($user->email)->send(new AccountCreated([
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ], $plainPassword));
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors([
                'reset' => "The password was reset, but the email to {$user->email} could not be sent. Check the address and try again.",
            ]);
        }

        return back()->with('status', "A new temporary password was emailed to {$user->email}.");
    })->name('users.password.reset');

    Route::delete('/users/{user}/logo', function (Request $request, User $user) {
        if (! can_edit_account($request->user(), $user)) {
            abort(403, 'Not allowed');
        }
        abort_unless(in_array($user->role, User::ORGANIZATION_LOGO_ROLES, true), 403, 'This account role cannot have an organization or office logo.');

        if ($user->org_logo && ! preg_match('#^https?://#i', $user->org_logo) && Storage::disk('public')->exists($user->org_logo)) {
            Storage::disk('public')->delete($user->org_logo);
        }
        $user->org_logo = null;
        if (Schema::hasColumn('users', 'org_logo_data')) {
            $user->org_logo_data = null;
            $user->org_logo_mime = null;
        }
        $user->save();

        return redirect()->route('users.edit', $user)->with('status', 'Organization logo removed.');
    })->name('users.logo.remove');

    // Placeholder routes for features referenced in dashboards
    Route::get('/proposals/review', function () {
        return view('admin.placeholder', ['title' => 'Proposal Review', 'description' => 'Initial proposal review queue (not implemented).']);
    })->name('proposals.review');

    Route::get('/proposals/second-review', [ProposalController::class, 'coordinatorIndex'])->name('proposals.second_review');
    Route::get('/proposals/{proposal}', [ProposalController::class, 'show'])->name('proposals.show');
    Route::post('/proposals/{proposal}/coordinator-review', [ProposalController::class, 'coordinatorReview'])->name('proposals.coordinator_review');

    // Projects: submission by organization accounts
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
    Route::post('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');

    // Secretary, CELP Coordinator, CELP Head & CSA Director review queues for projects
    Route::get('/proposal-tracking', [ProjectTrackingController::class, 'index'])->name('projects.tracking.index');
    Route::get('/proposal-tracking/{project}', [ProjectTrackingController::class, 'show'])->withTrashed()->whereNumber('project')->name('projects.tracking.show');
    Route::get('/proposal-tracking/{project}/csa-compliance', [CsaComplianceController::class, 'show'])->withTrashed()->whereNumber('project')->name('projects.csa_compliance.show');
    Route::post('/projects/{project}/csa-compliance/start', [CsaComplianceController::class, 'start'])->whereNumber('project')->name('projects.csa_compliance.start');
    Route::post('/projects/{project}/csa-compliance', [CsaComplianceController::class, 'save'])->whereNumber('project')->name('projects.csa_compliance.save');
    Route::post('/projects/{project}/csa-compliance/review', [CsaComplianceController::class, 'review'])->whereNumber('project')->name('projects.csa_compliance.review');
    Route::post('/projects/{project}/csa-compliance/loi-template', [CsaComplianceController::class, 'uploadLoiTemplate'])->whereNumber('project')->name('projects.csa_compliance.loi_template');
    Route::post('/projects/{project}/csa-compliance/signed-loi', [CsaComplianceController::class, 'uploadSignedLoi'])->whereNumber('project')->name('projects.csa_compliance.signed_loi');
    Route::post('/projects/{project}/csa-compliance/final-verification', [CsaComplianceController::class, 'verifySignedLoi'])->whereNumber('project')->name('projects.csa_compliance.final_verification');
    Route::post('/projects/{project}/csa-compliance/requirements', [CsaComplianceController::class, 'addRequirement'])->whereNumber('project')->name('projects.csa_compliance.requirements');
    Route::patch('/projects/{project}/csa-compliance/requirements/{requirement}', [CsaComplianceController::class, 'updateRequirement'])->whereNumber('project')->whereNumber('requirement')->name('projects.csa_compliance.requirements.update');
    Route::post('/projects/{project}/csa-compliance/apply-standard', [CsaComplianceController::class, 'applyStandard'])->whereNumber('project')->name('projects.csa_compliance.apply_standard');
    Route::get('/csa/documents/{document}/preview', [CsaComplianceController::class, 'preview'])->whereNumber('document')->name('csa.documents.preview');
    Route::get('/csa/documents/{document}/content', [CsaComplianceController::class, 'content'])->whereNumber('document')->name('csa.documents.content');
    Route::get('/csa/documents/{document}/download', [CsaComplianceController::class, 'download'])->whereNumber('document')->name('csa.documents.download');
    Route::get('/csa/requirements', [CsaComplianceController::class, 'checklist'])->name('csa.requirements.index');
    Route::post('/csa/requirements', [CsaComplianceController::class, 'storeStandard'])->name('csa.requirements.store');
    Route::put('/csa/requirements/{requirement}', [CsaComplianceController::class, 'updateStandard'])->whereNumber('requirement')->name('csa.requirements.update');
    Route::get('/csa/requirements/{requirement}/form', [CsaComplianceController::class, 'form'])->whereNumber('requirement')->name('csa.requirements.form');
    Route::get('/projects/review', [ProjectController::class, 'secretaryIndex'])->name('projects.secretary_review');
    Route::get('/projects/second-review', [ProjectController::class, 'coordinatorIndex'])->name('projects.coordinator_review');
    /**
     * Organization directory — readable by every authenticated role, including
     * participants. This is the discovery surface for About Us profiles.
     */
    Route::get('/organizations', [OrganizationDirectoryController::class, 'index'])
        ->name('organizations.index');
    Route::get('/organizations/{organization}', [OrganizationDirectoryController::class, 'show'])
        ->whereNumber('organization')
        ->name('organizations.show');

    // Shared read-only feed for general announcements. Volunteer recruitment
    // remains in the Browse Activities directory.
    Route::get('/announcements', [AnnouncementDirectoryController::class, 'index'])
        ->name('announcements.index');
    Route::get('/announcements/{announcement}', [AnnouncementDirectoryController::class, 'show'])
        ->whereNumber('announcement')
        ->name('announcements.show');

    // Central announcement center. Existing announcement routes above remain
    // available for backwards compatibility; the shared header is the primary
    // authenticated entry point.
    Route::prefix('/announcement-center')->controller(AnnouncementCenterController::class)->group(function () {
        Route::get('/', 'index')->name('announcement_center.index');
        Route::get('/summary', 'summary')->name('announcement_center.summary');
        Route::get('/create', 'create')->name('announcement_center.create');
        Route::post('/recipient-preview', 'previewRecipients')->name('announcement_center.preview_recipients');
        Route::post('/', 'store')->name('announcement_center.store');
        Route::get('/manage', 'manage')->name('announcement_center.manage');
        Route::get('/announcements/{announcement}/edit', 'edit')->name('announcement_center.edit');
        Route::put('/announcements/{announcement}', 'update')->name('announcement_center.update');
        Route::get('/announcements/{announcement}', 'show')->name('announcement_center.show');
        Route::post('/announcements/{announcement}/read', 'markRead')->name('announcement_center.read');
        Route::post('/announcements/{announcement}/archive', 'archive')->name('announcement_center.archive');
        Route::post('/announcements/{announcement}/restore', 'restore')->name('announcement_center.restore');
        Route::get('/announcements/{announcement}/attachments/{attachment}', 'downloadAttachment')
            ->name('announcement_center.attachments.download');
        Route::get('/announcements/{announcement}/attachments/{attachment}/preview/content', 'downloadAttachment')
            ->name('announcement_center.attachments.preview');
        Route::post('/read-all', 'markAllRead')->name('announcement_center.read_all');
    });

    // Read-only activity directory for every non-participant role. Participants
    // are redirected to their own feed, which additionally lets them apply.
    Route::get('/activities', [ActivityDirectoryController::class, 'index'])->name('activities.index');
    // whereNumber keeps this wildcard from swallowing literal sibling paths
    // such as /activities/monitor, which is registered further down.
    Route::get('/activities/{announcement}', [ActivityDirectoryController::class, 'show'])
        ->whereNumber('announcement')
        ->name('activities.show');
    Route::post('/activities/{announcement}/archive', [ActivityDirectoryController::class, 'archive'])->name('activities.archive');
    Route::post('/activities/{announcement}/restore', [ActivityDirectoryController::class, 'restore'])->name('activities.restore');
    Route::post('/activities/{announcement}/complete', [ActivityCompletionController::class, 'store'])->name('activities.completion.store');
    Route::post('/activities/{announcement}/completion/undo', [ActivityCompletionController::class, 'destroy'])->name('activities.completion.undo');

    Route::get('/narrative-reports', [NarrativeReportController::class, 'index'])->name('narrative_reports.index');
    Route::get('/narrative-reports/{announcement}/create', [NarrativeReportController::class, 'create'])
        ->whereNumber('announcement')->name('narrative_reports.create');
    Route::post('/narrative-reports/{announcement}', [NarrativeReportController::class, 'store'])
        ->whereNumber('announcement')->name('narrative_reports.store');
    Route::get('/narrative-reports/attachments/{attachment}/preview', [NarrativeReportController::class, 'previewAttachment'])
        ->whereNumber('attachment')->name('narrative_reports.attachments.preview');
    Route::get('/narrative-reports/attachments/{attachment}/preview/content', [NarrativeReportController::class, 'previewAttachmentContent'])
        ->whereNumber('attachment')->name('narrative_reports.attachments.preview.content');
    Route::get('/narrative-reports/attachments/{attachment}/download', [NarrativeReportController::class, 'downloadAttachment'])
        ->whereNumber('attachment')->name('narrative_reports.attachments.download');
    Route::get('/narrative-reports/secretary', [NarrativeReportController::class, 'secretaryIndex'])
        ->name('narrative_reports.secretary');
    Route::get('/narrative-reports/secretary/{report}', [NarrativeReportController::class, 'secretaryShow'])
        ->whereNumber('report')->name('narrative_reports.secretary.show');
    Route::post('/narrative-reports/secretary/{report}/review', [NarrativeReportController::class, 'secretaryReview'])
        ->whereNumber('report')->name('narrative_reports.secretary.review');
    Route::get('/narrative-reports/coordinator', [NarrativeReportController::class, 'coordinatorIndex'])
        ->name('narrative_reports.coordinator');
    Route::get('/narrative-reports/coordinator/{report}', [NarrativeReportController::class, 'coordinatorShow'])
        ->whereNumber('report')->name('narrative_reports.coordinator.show');
    Route::post('/narrative-reports/coordinator/{report}/review', [NarrativeReportController::class, 'coordinatorReview'])
        ->whereNumber('report')->name('narrative_reports.coordinator.review');
    Route::get('/narrative-reports/head', [NarrativeReportController::class, 'headIndex'])
        ->name('narrative_reports.head');
    Route::get('/narrative-reports/head/{report}', [NarrativeReportController::class, 'headShow'])
        ->whereNumber('report')->name('narrative_reports.head.show');
    Route::post('/narrative-reports/head/{report}/review', [NarrativeReportController::class, 'headReview'])
        ->whereNumber('report')->name('narrative_reports.head.review');
    Route::post('/narrative-reports/head/{report}/issue-certificate', [NarrativeReportController::class, 'issueCertificate'])
        ->whereNumber('report')->name('narrative_reports.head.issue_certificate');
    Route::get('/narrative-reports/certificates/{certificate}/preview', [NarrativeReportController::class, 'previewCertificate'])
        ->whereNumber('certificate')->name('narrative_reports.certificates.preview');
    Route::get('/narrative-reports/certificates/{certificate}/download', [NarrativeReportController::class, 'downloadCertificate'])
        ->whereNumber('certificate')->name('narrative_reports.certificates.download');
    Route::get('/activities/{announcement}/attachments/{attachment}/preview/content', [ActivityDirectoryController::class, 'attachment'])->name('activities.attachments.preview');
    Route::get('/activities/{announcement}/attachments/{attachment}/download', [ActivityDirectoryController::class, 'attachment'])->name('activities.attachments.download');

    Route::get('/projects/all', [ProjectController::class, 'allIndex'])->name('projects.all');
    Route::get('/projects/third-review', [ProjectController::class, 'celpHeadIndex'])->name('projects.celp_head_review');
    Route::get('/projects/fourth-review', [ProjectController::class, 'csaDirectorIndex'])->name('projects.csa_review');
    Route::get('/projects/{project}/review', [ProjectController::class, 'showForReview'])->name('projects.show_review');
    Route::get('/projects/attachments/{attachment}/preview', [ProjectController::class, 'previewAttachment'])->name('projects.attachments.preview');
    Route::get('/projects/attachments/{attachment}/preview/content', [ProjectController::class, 'previewAttachmentContent'])->name('projects.attachments.preview.content');
    Route::get('/projects/attachments/{attachment}/download', [ProjectController::class, 'downloadAttachment'])->name('projects.attachments.download');
    Route::post('/projects/{project}/secretary-review', [ProjectController::class, 'secretaryReview'])->name('projects.secretary_review.update');
    Route::post('/projects/{project}/coordinator-review', [ProjectController::class, 'coordinatorReview'])->name('projects.coordinator_review.update');
    Route::post('/projects/{project}/celp-head-review', [ProjectController::class, 'celpHeadReview'])->name('projects.celp_head_review.update');
    Route::post('/projects/{project}/csa-review', [ProjectController::class, 'csaDirectorReview'])->name('projects.csa_review.update');

    Route::get('/evaluation/templates', function () {
        return redirect()->route('templates.manage');
    })->name('evaluation.templates');

    // Templates routes
    /*
     * Templates. Reading is open to every authenticated user — the forms are
     * what initiators and participants are meant to download. Writing is gated
     * by middleware on the group, so a handler added later inherits the check
     * instead of having to repeat it.
     */
    Route::get('/templates', [TemplateController::class, 'index'])->name('templates.index');
    Route::get('/templates/{template}/preview', [TemplateController::class, 'preview'])->withTrashed()->name('templates.preview');
    Route::get('/templates/{template}/preview/content', [TemplateController::class, 'previewContent'])->withTrashed()->name('templates.preview.content');
    Route::get('/templates/{template}/download', [TemplateController::class, 'download'])->withTrashed()->name('templates.download');

    Route::middleware('can.manage.templates')->group(function () {
        Route::get('/templates/manage', [TemplateController::class, 'manage'])->name('templates.manage');
        Route::post('/templates', [TemplateController::class, 'store'])->name('templates.store');
        Route::post('/templates/{template}/replace', [TemplateController::class, 'replace'])->withTrashed()->name('templates.replace');
        Route::post('/templates/{template}/archive', [TemplateController::class, 'archive'])->withTrashed()->name('templates.archive');
        Route::post('/templates/{template}/restore', [TemplateController::class, 'restore'])->withTrashed()->name('templates.restore');
        Route::get('/templates/{template}/history', [TemplateController::class, 'history'])->withTrashed()->name('templates.history');
        Route::get('/templates/{template}/versions/{version}/preview', [TemplateController::class, 'versionPreview'])->withTrashed()->name('templates.versions.preview');
        Route::get('/templates/{template}/versions/{version}/preview/content', [TemplateController::class, 'versionContent'])->withTrashed()->name('templates.versions.content');
        Route::get('/templates/{template}/versions/{version}/download', [TemplateController::class, 'versionDownload'])->withTrashed()->name('templates.versions.download');
    });
    Route::get('/search', [SearchController::class, 'index'])->name('search.index');

    // Global notifications (bell dropdown + full list) for all authenticated roles
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/{id}/toggle-read', [NotificationController::class, 'toggleRead'])->name('notifications.toggle_read');
    Route::delete('/notifications/{id}', [NotificationController::class, 'dismiss'])->name('notifications.dismiss');
    Route::post('/notifications/{id}/restore', [NotificationController::class, 'restore'])->name('notifications.restore');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read_all');

    // Encoding itself belongs to the project initiator, so this staff entry
    // point lands on the evaluation list rather than on a form.
    Route::get('/evaluation/encode', [EvaluationController::class, 'index'])
        ->name('evaluation.encode');

    Route::get('/records', function () {
        return view('admin.placeholder', ['title' => 'Records & Archives', 'description' => 'Official records and historical archives.']);
    })->name('records.index');

    // Account password routes for logged-in users
    Route::get('/account/security', [LoginActivityController::class, 'personal'])
        ->name('account.security');
    Route::get('/account/security/login-activity', [LoginActivityController::class, 'personal'])
        ->name('account.login_activity');
    Route::post('/account/security/login-activity/{activity}/review', [LoginActivityController::class, 'review'])
        ->middleware('throttle:6,1')
        ->name('account.login_activity.review');
    Route::post('/account/security/mfa/disable', [MfaController::class, 'disable'])
        ->middleware('throttle:6,1')
        ->name('account.mfa.disable');
    Route::get('/audit/login-activity', [LoginActivityController::class, 'audit'])
        ->name('login-audit.index');

    Route::get('/security/audit-center', function (Request $request) {
        abort_unless(LoginActivityAccess::canViewAudit($request->user()), 403, 'Not allowed');

        return redirect()->route('login-audit.index');
    })->name('security.audit_center');

    Route::get('/account/privacy', function (Request $request) {
        return view('privacy.notice', ['privacyAccepted' => $request->user()->privacy_notice_accepted_at !== null]);
    })->name('privacy.notice');

    Route::post('/account/privacy/accept', function (Request $request) {
        $user = $request->user();
        if ($user->privacy_notice_accepted_at !== null) {
            return redirect()->route(dashboard_route_for($user))
                ->with('status', 'You have already accepted the Privacy Notice.');
        }
        $user->forceFill([
            'privacy_notice_accepted_at' => now(),
            'privacy_notice_version' => '1.0',
            'privacy_notice_ip' => $request->ip(),
            'privacy_notice_user_agent' => substr((string) $request->userAgent(), 0, 2000),
        ])->save();

        AuditLog::record(
            'privacy.accepted',
            'Accepted the Privacy Notice and Acceptable Use rules.',
            $user,
            ['version' => '1.0']
        );

        return redirect()->route(dashboard_route_for($user))
            ->with('status', 'Privacy Notice accepted.');
    })->name('privacy.accept');

    Route::post('/account/privacy/disagree', function (Request $request) {
        $user = $request->user();
        AuditLog::record(
            'privacy.disagreed',
            'Disagreed with the Privacy Notice and signed out.',
            $user,
            ['version' => '1.0']
        );

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'Privacy Notice declined. This demo session has ended.');
    })->name('privacy.disagree');

    Route::get('/account/password', function () {
        return redirect()->to(route('account.security').'#password');
    })->name('account.password')->middleware('auth');

    Route::post('/account/password', function (Request $request) {
        $request->validate([
            'current_password' => ['required', 'string', 'max:'.PasswordPolicy::MAX_LENGTH],
            'password' => PasswordPolicy::rules(),
        ], PasswordPolicy::messages());

        $user = $request->user();
        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->password = Hash::make($request->password);
        $user->must_change_password = false;   // releases ForcePasswordChange
        $user->save();

        if (Schema::hasColumn('users', 'privacy_notice_accepted_at')
            && $user->privacy_notice_required_at !== null
            && $user->privacy_notice_accepted_at === null) {
            return redirect()->route('privacy.notice')
                ->with('status', 'Password updated. Review and accept the Privacy Notice to continue.');
        }

        return redirect()
            ->to(route('account.security').'#password')
            ->with('status', 'Password updated.');
    })->name('account.password.update');

    Route::post('/account/profile-photo', [ProfilePhotoController::class, 'update'])
        ->name('account.profile-photo.update');
    Route::get('/account/profile-photo/view/{user}', [ProfilePhotoController::class, 'show'])
        ->name('account.profile-photo.show');
    Route::delete('/account/profile-photo', [ProfilePhotoController::class, 'destroy'])
        ->name('account.profile-photo.destroy');
    Route::post('/account/mobile-number/request', [MobileNumberController::class, 'requestCode'])
        ->middleware('throttle:30,1')
        ->name('account.mobile-number.request');
    Route::post('/account/mobile-number/verify', [MobileNumberController::class, 'verifyCode'])
        ->middleware('throttle:60,1')
        ->name('account.mobile-number.verify');
    Route::post('/users/{user}/profile-photo', [ProfilePhotoController::class, 'updateManaged'])
        ->whereNumber('user')->name('users.profile-photo.update');
    Route::delete('/users/{user}/profile-photo', [ProfilePhotoController::class, 'destroyManaged'])
        ->whereNumber('user')->name('users.profile-photo.destroy');

    Route::get('/attendance', [AttendanceRecordsController::class, 'index'])->name('attendance.index');
    Route::get('/attendance/activities/{project}', [AttendanceRecordsController::class, 'activity'])->whereNumber('project')->name('attendance.activities.show');
    Route::get('/attendance/participants/{participant}', [AttendanceRecordsController::class, 'participant'])->name('attendance.participants.show');

    Route::get('/activities/monitor', function () {
        return view('admin.placeholder', ['title' => 'Activities Monitor', 'description' => 'Monitor ongoing, pending and approved activities.']);
    })->name('activities.monitor');

    Route::get('/evaluations/view', [EvaluationController::class, 'index'])
        ->name('evaluations.view');

    Route::get('/evaluation-results', [EvaluationResultsController::class, 'index'])
        ->name('evaluation_results.index');
    Route::get('/evaluation-results/compare', [EvaluationResultsController::class, 'compare'])
        ->name('evaluation_results.compare');
    Route::get('/evaluation-results/export/{format}', [EvaluationResultsController::class, 'export'])
        ->whereIn('format', ['csv', 'docx', 'pdf', 'xlsx', 'print'])
        ->name('evaluation_results.export');
    Route::get('/evaluation-results/{announcement}/export/{format}', [EvaluationResultsController::class, 'activityExport'])
        ->whereNumber('announcement')
        ->whereIn('format', ['csv', 'docx', 'pdf', 'xlsx', 'print'])
        ->name('evaluation_results.activity_export');
    Route::get('/evaluation-results/{announcement}', [EvaluationResultsController::class, 'show'])
        ->whereNumber('announcement')
        ->name('evaluation_results.show');

    Route::controller(CelpStaffReportController::class)->group(function () {
        Route::get('/reports/coordinator', 'index')->name('reports.coordinator');
        Route::get('/reports/coordinator/{report}', 'show')->name('reports.coordinator.show');
        Route::get('/reports/secretary', 'index')->name('reports.secretary');
        Route::get('/reports/secretary/{report}', 'show')->name('reports.secretary.show');
    });

    Route::controller(CsaReportController::class)
        ->prefix('/csa-director/reports')
        ->name('csa.reports.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{report}', 'show')->name('show');
        });

    /**
     * CELP Head accomplishment reports. Each renders on screen, prints to PDF,
     * and exports CSV via ?format=csv.
     */
    Route::controller(ReportController::class)->group(function () {
        Route::get('/reports/operational', 'index')->name('reports.operational');
        Route::get('/reports/project-status', 'projectStatus')->name('reports.project_status');
        Route::get('/reports/activities', 'activities')->name('reports.activities');
        Route::get('/reports/attendance', 'attendance')->name('reports.attendance');
        Route::get('/reports/volunteers', 'volunteers')->name('reports.volunteers');
        Route::get('/reports/evaluations', 'evaluations')->name('reports.evaluations');
        Route::get('/volunteer-records', 'volunteers')->name('volunteer_records.index');
    });

    Route::post('/users/create', function (Request $request) {
        $user = auth()->user();

        $allowedRoles = array_keys(creatable_roles_for($user));

        if (empty($allowedRoles)) {
            abort(403, 'You are not authorized to create accounts.');
        }

        // Institutional and personal addresses are both accepted. RFC + DNS
        // validation catches malformed or non-mail domains, confirmation catches
        // mismatched input, and the existing login OTP verifies mailbox control.
        $domains = allowed_account_email_domains();
        $emailRules = ['required', 'email:rfc,dns', 'max:255', 'unique:users,email', 'confirmed'];
        if ($domains) {
            $emailRules[] = 'ends_with:'.implode(',', array_map(fn ($d) => '@'.$d, $domains));
        }

        $domainList = implode(' or ', array_map(fn ($d) => '@'.$d, $domains));

        if ($request->input('role') === 'participant') {
            $request->merge(app(AcademicCatalog::class)->normalize($request->only(AcademicCatalog::PROFILE_FIELDS)));
        }
        if (in_array($request->input('role'), ['student_org', 'college_department'], true)) {
            $request->merge(['org_acronym' => strtoupper(trim((string) $request->input('org_acronym', '')))]);
        }
        if (in_array($request->input('role'), User::OFFICE_ACCOUNT_ROLES, true)) {
            $officeAcronym = strtoupper(trim((string) $request->input('office_acronym', '')));
            $request->merge(['office_acronym' => $officeAcronym === '' ? null : $officeAcronym]);
        }

        $organizationRoles = array_merge(['student_org', 'college_department'], User::OFFICE_ACCOUNT_ROLES);
        $creationRules = [
            'username' => 'required|string|max:255|unique:users,username',
            'firstname' => 'required|string|max:255',
            'middlename' => 'nullable|string|max:255',
            'lastname' => 'required|string|max:255',
            'suffix' => 'nullable|string|max:50',
            'email' => $emailRules,
            'role' => ['required', 'string', 'in:'.implode(',', $allowedRoles)],
            'organization_name' => [
                Rule::requiredIf(fn () => in_array($request->input('role'), $organizationRoles, true)),
                'nullable', 'string', 'max:255',
            ],
            'org_logo' => [
                Rule::prohibitedIf(fn () => ! in_array($request->input('role'), User::ORGANIZATION_LOGO_ROLES, true)),
                'nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048',
            ],
            'org_description' => [
                Rule::prohibitedIf(fn () => ! in_array($request->input('role'), User::ORGANIZATION_PROFILE_ROLES, true)),
                'nullable', 'string', 'max:300',
            ],
            'org_acronym' => [
                Rule::requiredIf(fn () => in_array($request->input('role'), ['student_org', 'college_department'], true)),
                'nullable', 'string', 'max:32',
                Rule::unique('users', 'org_acronym')->where(fn ($query) => $query->where('role', $request->input('role'))),
            ],
            // Student organizations must be classified; colleges/departments must not.
            'org_classification' => [
                Rule::requiredIf(fn () => $request->input('role') === 'student_org'),
                'nullable', Rule::in(array_keys(User::ORG_CLASSIFICATIONS)),
            ],

            // Participant classification and the fields each one carries.
            'participant_type' => [
                Rule::requiredIf(fn () => $request->input('role') === 'participant'),
                'nullable', Rule::in(array_keys(User::PARTICIPANT_TYPES)),
            ],
            'id_number' => [
                Rule::requiredIf(fn () => $request->input('role') === 'participant'),
                'nullable', 'string', 'max:50',
                Rule::unique('users', 'id_number'),
            ],
            'affiliation' => [
                Rule::requiredIf(fn () => $request->input('role') === 'participant'),
                'nullable', 'string', 'max:255',
            ],
            // Students and alumni provide their program.
            'program' => [
                Rule::requiredIf(fn () => in_array($request->input('participant_type'), ['student', 'alumni'], true)),
                'nullable', 'string', 'max:160',
            ],
            'employment_type' => [
                Rule::requiredIf(fn () => $request->input('participant_type') === 'employee'),
                'nullable', Rule::in(array_keys(User::EMPLOYMENT_TYPES)),
            ],
            'year_graduated' => [
                Rule::requiredIf(fn () => $request->input('participant_type') === 'alumni'),
                'nullable', 'integer', 'min:1900', 'max:'.now()->year,
            ],
        ];
        if ($request->input('role') === 'participant') {
            $creationRules = array_replace($creationRules, app(AcademicCatalog::class)->rules($request->all()));
        }
        if (in_array($request->input('role'), User::OFFICE_ACCOUNT_ROLES, true)) {
            $creationRules['office_acronym'] = 'nullable|string|max:32';
        }
        $request->validate($creationRules, [
            'email.email' => 'That email address does not exist or its domain cannot receive mail. Please check the spelling.',
            'email.dns' => 'That email domain cannot receive mail. Please check the spelling.',
            'email.confirmed' => 'The two email addresses do not match. Please retype it to confirm.',
            'email.ends_with' => "Accounts must use an institutional address ending in {$domainList}.",
            'email.unique' => 'That email address is already registered to another account.',
            'organization_name.required' => 'Please enter the student organization, college / department, or office name.',
            'org_acronym.required' => 'Please enter the organization or college / department acronym.',
            'password.confirmed' => 'Password confirmation does not match.',
            'org_classification.required' => 'Please choose whether this organization is co-curricular or extra-curricular.',
            'participant_type.required' => 'Please choose whether this is a Student, Employee or Alumni account.',
            'id_number.required' => 'Please enter the ID number for this participant.',
            'id_number.unique' => 'That ID number is already assigned to another account.',
            'affiliation.required' => 'Please enter the college, department or office.',
            'program.required' => 'Please choose the program.',
            'affiliation.in' => 'Choose a college, department or office from the academic list.',
            'program.in' => 'Choose a program belonging to the selected college or department.',
            'employment_type.required' => 'Please choose teaching or non-teaching.',
            'year_graduated.required' => 'Please enter the year this alumnus graduated.',
        ]);

        $middleName = trim((string) $request->input('middlename', ''));
        $middleName = $middleName !== '' ? $middleName : null;
        $fullName = implode(' ', array_filter([
            $request->firstname,
            $middleName,
            $request->lastname,
        ], static fn ($part) => $part !== null && $part !== ''));

        // Generated, not chosen by the creator: nobody but the account holder
        // should ever know this, and it is replaced at first login anyway.
        $plainPassword = Str::password(8, symbols: false);

        $orgLogoPath = null;
        $orgLogoData = null;
        $orgLogoMime = null;
        if ($request->hasFile('org_logo') && in_array($request->input('role'), User::ORGANIZATION_LOGO_ROLES, true)) {
            if (Schema::hasColumn('users', 'org_logo_data')) {
                $orgLogoData = User::imageDatabaseValue($request->file('org_logo')->get());
                $orgLogoMime = $request->file('org_logo')->getMimeType();
            } else {
                $orgLogoPath = $request->file('org_logo')->store('org_logos', 'public');
            }
        }

        $accountAttributes = [
            'username' => $request->username,
            'name' => $fullName,
            'first_name' => $request->firstname,
            'middle_name' => $middleName,
            'last_name' => $request->lastname,
            'suffix' => $request->suffix,
            'email' => $request->email,
            'password' => Hash::make($plainPassword),
            'must_change_password' => true,
            'privacy_notice_required_at' => now(),
            'role' => $request->role,
            'created_by' => $user->id,
            'organization_name' => $request->organization_name,
            'org_acronym' => in_array($request->input('role'), ['student_org', 'college_department'], true)
                ? $request->org_acronym : null,
            'org_logo' => $orgLogoPath,
            'org_logo_data' => $orgLogoData,
            'org_logo_mime' => $orgLogoMime,
            'org_description' => $request->org_description,
            // Classification/detail fields only apply to their own account type;
            // the form hides the rest, and validation nulls them out here.
            'org_classification' => $request->input('role') === 'student_org'
                ? $request->input('org_classification') : null,
            'participant_type' => $request->input('role') === 'participant'
                ? $request->input('participant_type') : null,
            'id_number' => $request->input('role') === 'participant' ? $request->input('id_number') : null,
            'affiliation' => $request->input('role') === 'participant' ? $request->input('affiliation') : null,
            'program' => $request->input('role') === 'participant' && in_array($request->input('participant_type'), ['student', 'alumni'], true)
                ? $request->input('program') : null,
            'employment_type' => $request->input('role') === 'participant' && $request->input('participant_type') === 'employee'
                ? $request->input('employment_type') : null,
            'year_graduated' => $request->input('role') === 'participant' && $request->input('participant_type') === 'alumni'
                ? $request->input('year_graduated') : null,
            'is_active' => true,
            // Staff-created accounts must complete the existing email OTP gate
            // on first sign-in; the creator cannot prove mailbox ownership.
            'email_verified_at' => null,
        ];
        if (in_array($request->input('role'), User::OFFICE_ACCOUNT_ROLES, true)) {
            $accountAttributes['office_acronym'] = $request->office_acronym;
        }

        $created = User::create($accountAttributes);

        AuditLog::record(
            'account.created',
            "Created a {$created->role} account for {$created->name}.",
            $created,
            ['email' => $created->email, 'role' => $created->role]
        );

        // The account exists either way, but whether its password actually
        // reached the recipient is the creator's problem to know about — a
        // silent failure here used to look identical to success.
        $mailed = true;
        $mailError = null;
        try {
            Mail::to($created->email)->send(new AccountCreated([
                'name' => $created->name,
                'email' => $created->email,
                'role' => $created->role,
            ], $plainPassword));
        } catch (Throwable $e) {
            report($e);
            $mailed = false;
            $mailError = $e->getMessage();
        }

        return redirect()->route('users.created')->with([
            'created_user_id' => $created->id,
            'created_mailed' => $mailed,
            'created_mail_error' => $mailError,
        ]);
    })->name('users.store');

    /**
     * Post-creation confirmation. A separate GET (rather than rendering from the
     * POST) so a refresh can't re-submit the form.
     */
    Route::get('/users/created', function (Request $request) {
        $createdId = session('created_user_id');
        if (! $createdId) {
            return redirect()->route('users.index');
        }

        $created = User::find($createdId);
        if (! $created) {
            return redirect()->route('users.index');
        }

        // Only the creator (or a CELP Head) may see the confirmation.
        $auth = $request->user();
        abort_unless($created->created_by === $auth->id || $auth->role === 'celp_head', 403);

        return view('users.created', [
            'created' => $created,
            'mailed' => (bool) session('created_mailed', true),
            'mailError' => session('created_mail_error'),
        ]);
    })->name('users.created');

    /*
     * Help & Support Center — accessible to all authenticated ProjectLink roles
     * via the top-bar question-mark icon. Role-based access control is enforced
     * inside SupportCenterController and SupportTicketPolicy.
     */
    Route::prefix('support')->name('support.')->group(function () {
        Route::get('/', [SupportCenterController::class, 'index'])->name('index');
        Route::get('/create', [SupportCenterController::class, 'create'])->name('create');
        Route::post('/tickets', [SupportCenterController::class, 'store'])
            ->middleware('throttle:support-ticket')
            ->name('store');
        Route::get('/my-tickets', [SupportCenterController::class, 'myTickets'])->name('my_tickets');
        Route::get('/manage', [SupportCenterController::class, 'manage'])->name('manage');
        Route::get('/routing', [SupportCenterController::class, 'routing'])->name('routing');
        Route::patch('/routing/{rule}', [SupportCenterController::class, 'updateRouting'])->name('routing.update');

        Route::get('/tickets/{ticket}', [SupportCenterController::class, 'show'])->name('tickets.show');
        Route::post('/tickets/{ticket}/reply', [SupportCenterController::class, 'reply'])->name('tickets.reply');
        Route::patch('/tickets/{ticket}/status', [SupportCenterController::class, 'updateStatus'])->name('tickets.status');
        Route::patch('/tickets/{ticket}/reassign', [SupportCenterController::class, 'reassign'])->name('tickets.reassign');
        Route::post('/tickets/{ticket}/escalate', [SupportCenterController::class, 'escalate'])->name('tickets.escalate');
        Route::post('/tickets/{ticket}/confirm', [SupportCenterController::class, 'confirmResolution'])->name('tickets.confirm');
        Route::post('/tickets/{ticket}/reopen', [SupportCenterController::class, 'reopen'])->name('tickets.reopen');
        Route::get('/attachments/{attachment}', [SupportCenterController::class, 'downloadAttachment'])->name('attachments.download');
    });
});
