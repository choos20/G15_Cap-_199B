<?php

namespace Tests\Feature;

use App\Http\Controllers\AttendanceController;
use App\Models\AttendanceSession;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AttendanceSessionCreationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('role')->default('participant');
            $table->boolean('must_change_password')->default(false);
            $table->timestamps();
        });
        Schema::create('projects', function (Blueprint $table) {
            $table->softDeletes('archived_at');
            $table->id();
            $table->string('title');
            $table->unsignedBigInteger('created_by');
            $table->string('status');
            $table->timestamps();
        });
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->string('qr_token')->unique();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedSmallInteger('radius_meters')->default(50);
            $table->timestamp('opens_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->string('status')->default('open');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Schema::dropIfExists('attendance_sessions');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_initiators_cannot_schedule_past_sessions_but_can_schedule_today_or_future(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-28 14:00:00'));
        $organizer = User::factory()->create([
            'role' => 'student_org',
            'must_change_password' => false,
        ]);
        $yesterdayProject = $this->createApprovedProject($organizer);
        $earlierTodayProject = $this->createApprovedProject($organizer);
        $todayProject = $this->createApprovedProject($organizer);
        $futureProject = $this->createApprovedProject($organizer);

        $this->actingAs($organizer)
            ->from(route('student_org.attendance'))
            ->post(route('student_org.attendance.store'), $this->sessionData($yesterdayProject, '2026-10-27T14:00', '2026-10-27T15:00'))
            ->assertRedirect(route('student_org.attendance'))
            ->assertSessionHasErrors('opens_at');

        $this->actingAs($organizer)
            ->from(route('student_org.attendance'))
            ->post(route('student_org.attendance.store'), $this->sessionData($earlierTodayProject, '2026-10-28T13:59', '2026-10-28T15:00'))
            ->assertRedirect(route('student_org.attendance'))
            ->assertSessionHasErrors('opens_at');

        $this->assertDatabaseCount('attendance_sessions', 0);

        $this->actingAs($organizer)
            ->post(route('student_org.attendance.store'), $this->sessionData($todayProject, '2026-10-28T14:00', '2026-10-28T15:00'))
            ->assertRedirect(route('student_org.attendance'))
            ->assertSessionHasNoErrors();

        $this->actingAs($organizer)
            ->post(route('student_org.attendance.store'), $this->sessionData($futureProject, '2027-03-01T10:00', '2027-03-01T11:00'))
            ->assertRedirect(route('student_org.attendance'))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, AttendanceSession::count());
        $this->assertDatabaseHas('attendance_sessions', ['project_id' => $todayProject->id, 'radius_meters' => 20]);
        $this->assertDatabaseHas('attendance_sessions', ['project_id' => $futureProject->id, 'radius_meters' => 20]);
    }

    public function test_rotation_replaces_the_token_and_is_forbidden_after_expiry(): void
    {
        $organizer = User::factory()->create(['role' => 'student_org', 'must_change_password' => false]);
        $project = $this->createApprovedProject($organizer);
        $session = AttendanceSession::create([
            'project_id' => $project->id, 'latitude' => 14.5995, 'longitude' => 120.9842,
            'opens_at' => now()->subHour(), 'closes_at' => now()->addHour(), 'status' => 'open',
        ]);
        $oldToken = $session->qr_token;

        $this->actingAs($organizer)->post(route('student_org.attendance.regenerate', $session))->assertRedirect();
        $newToken = $session->fresh()->qr_token;
        $this->assertNotSame($oldToken, $newToken);
        $this->get(route('attendance.scan.view', $oldToken))->assertNotFound();

        $session->update(['closes_at' => now()->subMinute()]);
        $this->post(route('student_org.attendance.regenerate', $session))->assertForbidden();
        $this->assertSame($newToken, $session->fresh()->qr_token);
    }

    private function createApprovedProject(User $organizer): Project
    {
        return Project::create([
            'title' => 'Community Activity',
            'created_by' => $organizer->id,
            'status' => 'csa_cleared',
        ]);
    }

    public function test_both_initiator_roles_must_have_csa_clearance_before_creating_or_using_attendance(): void
    {
        foreach (['student_org', 'college_department'] as $role) {
            $organizer = User::factory()->create(['role' => $role, 'must_change_password' => false]);
            $project = $this->createApprovedProject($organizer);
            $project->update(['status' => 'approved']);
            $this->actingAs($organizer)->post(route('student_org.attendance.store'), $this->sessionData($project, now()->addHour()->format('Y-m-d H:i:s'), now()->addHours(2)->format('Y-m-d H:i:s')))->assertNotFound();
            $request = Request::create('/student-org/attendance');
            $request->setUserResolver(fn () => $organizer);
            $view = app(AttendanceController::class)->index($request);
            $this->assertTrue($view->getData()['approvedProjects']->isEmpty());
            $session = AttendanceSession::create(['project_id' => $project->id, 'latitude' => 14.5995, 'longitude' => 120.9842, 'opens_at' => now()->subHour(), 'closes_at' => now()->addHour(), 'status' => 'open']);
            $this->assertFalse($session->isActive());
            $this->post(route('student_org.attendance.regenerate', $session))->assertForbidden();
            $this->post(route('student_org.attendance.confirm', $session), ['preview_token' => (string) Str::uuid()])->assertForbidden();
            $project->update(['status' => 'csa_cleared']);
            $this->assertTrue($session->fresh()->isActive());
        }
    }

    public function test_selector_shows_all_owned_cleared_projects_and_disables_existing_sessions(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        $owner = User::factory()->create(['role' => 'student_org']);
        $other = User::factory()->create(['role' => 'college_department']);
        $ready = $this->createApprovedProject($owner);
        $ready->update(['title' => 'Bayanihan: Hope in Every Pack']);
        $withOpenSession = $this->createApprovedProject($owner);
        $withOpenSession->update(['title' => 'Existing open activity']);
        $withClosedSession = $this->createApprovedProject($owner);
        $withClosedSession->update(['title' => 'Existing closed activity']);
        $unapproved = $this->createApprovedProject($owner);
        $unapproved->update(['status' => 'approved']);
        $archived = $this->createApprovedProject($owner);
        $archived->delete();
        $this->createApprovedProject($other);
        foreach ([$withOpenSession, $withClosedSession] as $project) {
            AttendanceSession::create(['project_id' => $project->id, 'latitude' => 14.5995, 'longitude' => 120.9842, 'opens_at' => now()->subHour(), 'closes_at' => now()->addHour(), 'status' => $project->is($withOpenSession) ? 'open' : 'closed']);
        }

        $this->actingAs($owner);
        $request = Request::create('/student-org/attendance');
        $request->setUserResolver(fn () => $owner);
        $view = app(AttendanceController::class)->index($request);
        $data = $view->getData();
        $this->assertEqualsCanonicalizing([$ready->id, $withOpenSession->id, $withClosedSession->id], $data['approvedProjects']->modelKeys());
        $this->assertEqualsCanonicalizing([$withOpenSession->id, $withClosedSession->id], $data['projectsWithSessions']->all());
        $html = $view->with('errors', new \Illuminate\Support\ViewErrorBag())->render();
        $this->assertStringContainsString('CSA-cleared activity', $html);
        $this->assertMatchesRegularExpression('/<option value="'.$ready->id.'"\s*>Bayanihan: Hope in Every Pack<\/option>/', $html);
        foreach ([$withOpenSession, $withClosedSession] as $project) {
            $this->assertMatchesRegularExpression('/<option value="'.$project->id.'" disabled[^>]*>[^<]*Attendance session already exists<\/option>/', $html);
        }
        $this->assertStringNotContainsString('<option value="'.$unapproved->id.'"', $html);
        $this->assertStringNotContainsString('<option value="'.$archived->id.'"', $html);

        $this->post(route('student_org.attendance.store'), $this->sessionData($withClosedSession, now()->addHour()->format('Y-m-d H:i:s'), now()->addHours(2)->format('Y-m-d H:i:s')))->assertSessionHasErrors('project_id');
        $this->assertDatabaseCount('attendance_sessions', 2);
    }

    public function test_owner_can_reopen_closed_and_expired_sessions_with_records_preserved_and_new_qr(): void
    {
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('session_id'); $table->unsignedBigInteger('user_id');
            $table->timestamp('check_in_at')->nullable(); $table->timestamp('check_out_at')->nullable();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('actor_id')->nullable(); $table->string('actor_name');
            $table->string('actor_role')->nullable(); $table->string('action'); $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable(); $table->string('subject_label')->nullable();
            $table->text('summary'); $table->text('context')->nullable(); $table->timestamps();
        });
        foreach (['student_org', 'college_department'] as $role) {
            $owner = User::factory()->create(['role' => $role]);
            foreach (['closed', 'open'] as $state) {
                $project = $this->createApprovedProject($owner);
                $session = AttendanceSession::create(['project_id' => $project->id, 'latitude' => 14.5995, 'longitude' => 120.9842, 'opens_at' => now()->subHours(2), 'closes_at' => now()->subHour(), 'status' => $state]);
                $oldToken = $session->qr_token;
                $recordId = \Illuminate\Support\Facades\DB::table('attendance_records')->insertGetId(['session_id' => $session->id, 'user_id' => $owner->id, 'check_in_at' => now()->subHours(2), 'check_out_at' => now()->subHour()]);
                $originalRecord = (array) \Illuminate\Support\Facades\DB::table('attendance_records')->find($recordId);
                $close = now()->addHours(2)->startOfMinute();
                $this->actingAs($owner)->post(route('student_org.attendance.reopen', $session), ['reopen_closes_at' => $close->format('Y-m-d\TH:i')])->assertRedirect(route('student_org.attendance'))->assertSessionHasNoErrors();
                $session->refresh();
                $this->assertTrue($session->isActive());
                $this->assertTrue($session->closes_at->equalTo($close));
                $this->assertNotSame($oldToken, $session->qr_token);
                $this->assertSame($originalRecord, (array) \Illuminate\Support\Facades\DB::table('attendance_records')->find($recordId));
                $this->assertDatabaseHas('audit_logs', ['action' => 'attendance.session_reopened', 'subject_id' => $session->id, 'actor_id' => $owner->id]);
                $this->get(route('attendance.scan.view', $oldToken))->assertNotFound();
                $this->post(route('student_org.attendance.reopen', $session), ['reopen_closes_at' => $close->format('Y-m-d\TH:i')])->assertStatus(409);
            }
        }
        $this->assertDatabaseCount('attendance_sessions', 4);
        $this->assertDatabaseCount('attendance_records', 4);
    }

    public function test_reopening_requires_ownership_csa_clearance_and_a_future_closing_time(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $other = User::factory()->create(['role' => 'college_department']);
        $participant = User::factory()->create(['role' => 'participant']);
        $project = $this->createApprovedProject($owner);
        $session = AttendanceSession::create(['project_id' => $project->id, 'latitude' => 14.5995, 'longitude' => 120.9842, 'opens_at' => now()->subHours(2), 'closes_at' => now()->subHour(), 'status' => 'closed']);
        $token = $session->qr_token;
        $url = route('student_org.attendance.reopen', $session);
        $valid = ['reopen_closes_at' => now()->addHours(2)->format('Y-m-d\TH:i')];
        $this->actingAs($other)->post($url, $valid)->assertForbidden();
        $this->actingAs($participant)->post($url, $valid)->assertForbidden();
        $this->actingAs($owner)->post($url, [])->assertSessionHasErrors('reopen_closes_at');
        $this->post($url, ['reopen_closes_at' => now()->subMinute()->format('Y-m-d\TH:i')])->assertSessionHasErrors('reopen_closes_at');
        $this->post($url, ['reopen_closes_at' => now()->addYears(2)->format('Y-m-d\TH:i')])->assertSessionHasErrors('reopen_closes_at');
        $project->update(['status' => 'approved']);
        $this->post($url, $valid)->assertForbidden();
        $this->assertSame('closed', $session->fresh()->status);
        $this->assertSame($token, $session->fresh()->qr_token);
    }

    private function sessionData(Project $project, string $opensAt, string $closesAt): array
    {
        return [
            'project_id' => $project->id,
            'latitude' => '14.5995',
            'longitude' => '120.9842',
            'opens_at' => $opensAt,
            'closes_at' => $closesAt,
        ];
    }
}
