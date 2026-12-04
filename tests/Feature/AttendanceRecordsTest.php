<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AttendanceRecordsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('role');
            foreach (['organization_name', 'id_number', 'participant_type', 'program', 'affiliation'] as $field) {
                $table->string($field)->nullable();
            }
            $table->timestamps();
        });
        Schema::create('projects', function (Blueprint $table): void {
            $table->softDeletes('archived_at');
            $table->id();
            $table->string('title');
            $table->foreignId('created_by');
            $table->string('status')->default('approved');
            $table->timestamps();
        });
        Schema::create('attendance_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id');
            $table->dateTime('opens_at');
            $table->dateTime('closes_at')->nullable();
            $table->string('status')->default('closed');
            $table->timestamps();
        });
        Schema::create('attendance_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('session_id');
            $table->foreignId('user_id');
            $table->string('status');
            $table->string('attendance_source')->default('qr');
            $table->string('check_in_status')->nullable();
            $table->string('check_out_status')->nullable();
            $table->dateTime('check_in_at')->nullable();
            $table->dateTime('check_out_at')->nullable();
            $table->dateTime('scanned_at')->nullable();
            $table->timestamps();
        });
        Schema::create('project_participant_enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id');
            $table->foreignId('user_id')->nullable();
            $table->foreignId('attendance_session_id')->nullable();
            foreach (['participant_name', 'participant_id_number', 'roster_code', 'attendance_status', 'attendance_check_in', 'attendance_check_out'] as $field) {
                $table->string($field)->nullable();
            }
            $table->timestamp('attendance_recorded_at')->nullable();
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_11_23_000001_create_academic_catalog_tables.php'))->up();
        $department = DB::table('academic_departments')->insertGetId(['code' => 'COECS', 'name' => 'College of Engineering and Computer Studies']);
        DB::table('academic_programs')->insert([
            ['department_id' => $department, 'code' => 'BSIT', 'name' => 'Bachelor of Science in Information Technology'],
            ['department_id' => $department, 'code' => 'BSCE', 'name' => 'Bachelor of Science in Civil Engineering'],
        ]);
    }

    public function test_all_three_staff_roles_can_monitor_attendance_across_organizers_with_a_separate_menu(): void
    {
        $project = $this->project('Community outreach');
        $other = $this->project('Department extension', 'college_department');
        $this->record($this->attendanceSession($project), $this->participant('Alice Student'));
        $this->record($this->attendanceSession($other), $this->participant('Bert Student'));
        foreach (['celp_head', 'coordinator', 'celp_secretary'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $response = $this->get(route('attendance.index'))->assertOk()
                ->assertSee('Community outreach')->assertSee('Department extension')
                ->assertSee('Attendance Records')->assertSee('Reports');
            $this->assertSame(2, $response->viewData('summary')['attendees']);
            $this->assertSame(2, $response->viewData('rows')->total());
            $this->get(route('attendance.index', ['view' => 'participants']))->assertOk()
                ->assertSee('Alice Student')->assertSee('Bert Student');
            $this->get(route('attendance.activities.show', $other))->assertOk()->assertSee('Bert Student')->assertDontSee('Alice Student');
        }
    }

    public function test_other_roles_and_guests_cannot_access_staff_records_history_print_or_exports(): void
    {
        $urls = [route('attendance.index'), route('attendance.index', ['format' => 'csv']), route('attendance.index', ['format' => 'print']), route('attendance.activities.show', 999), route('attendance.participants.show', 'account-999')];
        $this->get(route('attendance.index'))->assertRedirect(route('login'));
        foreach (['participant', 'external_participant', 'student_org', 'college_department', 'csa_director'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach ($urls as $url) {
                $this->get($url)->assertForbidden();
            }
        }
    }

    public function test_duplicates_are_resolved_per_session_and_unique_people_are_not_inflated(): void
    {
        $project = $this->project();
        $first = $this->attendanceSession($project);
        $second = $this->attendanceSession($project, '2026-11-11 08:00:00');
        $alice = $this->participant('Alice Student');
        $this->record($first, $alice, ['status' => 'completed', 'updated_at' => '2026-11-23 09:00:00']);
        // A newer ID can still be an older observation; use the latest saved update.
        $this->record($first, $alice, ['status' => 'expired', 'updated_at' => '2026-11-20 09:00:00']);
        $this->record($first, $alice, ['status' => 'duplicate', 'updated_at' => '2026-11-24 09:00:00']);
        $this->record($second, $alice, ['status' => 'partial', 'attendance_source' => 'manual_csv', 'check_in_status' => 'Present']);
        $external = $this->external($project, $first, 'Paper Visitor');
        $this->external($project, $first, 'Account roster copy', ['user_id' => $alice->id]);
        $this->staff();
        $response = $this->get(route('attendance.index'))->assertOk();
        $this->assertSame(['activities' => 1, 'attendees' => 2, 'entries' => 3, 'completed' => 2, 'partial' => 1], $response->viewData('summary'));
        $activity = $response->viewData('rows')->sole();
        $this->assertEquals(2, $activity->session_count);
        $this->assertEquals(2, $activity->attendee_count);
        $this->assertEquals(3, $activity->entry_count);
        $this->assertEquals(1, $response->viewData('breakdowns')['program']->firstWhere('program', 'BSIT')->total);
        $people = $this->get(route('attendance.index', ['view' => 'participants']))->assertOk()->viewData('rows');
        $this->assertSame(2, $people->total());
        $history = $this->get(route('attendance.participants.show', 'account-'.$alice->id))->assertOk();
        $this->assertSame(2, $history->viewData('rows')->total());
        $this->get(route('attendance.participants.show', 'external-'.$external))->assertOk()->assertSee('Paper Visitor');
    }

    public function test_absence_is_explicit_and_incomplete_or_rejected_records_do_not_confirm_attendance(): void
    {
        $project = $this->project();
        $session = $this->attendanceSession($project);
        $this->record($session, $this->participant('Absent Student'), ['status' => 'absent', 'attendance_source' => 'manual_csv', 'check_in_status' => 'Absent', 'check_out_status' => 'Absent']);
        $this->record($session, $this->participant('Incomplete Student'), ['status' => 'partial', 'attendance_source' => 'offline_csv']);
        $this->record($session, $this->participant('Rejected Student'), ['status' => 'out_of_range']);
        $this->external($project, $session, 'No attendance yet', ['attendance_recorded_at' => null]);
        $this->staff();
        $response = $this->get(route('attendance.activities.show', $project))->assertOk()->assertDontSee('No attendance yet');
        $this->assertSame(0, $response->viewData('summary')['attendees']);
        $this->assertSame(3, $response->viewData('summary')['entries']);
        $incomplete = $response->viewData('rows')->firstWhere('name', 'Incomplete Student');
        $this->assertSame('Not recorded', $incomplete->check_in_label);
        $this->assertSame('Not recorded', $incomplete->check_out_label);
        $this->get(route('attendance.activities.show', ['project' => $project, 'status' => 'absent']))->assertOk()->assertSee('Absent Student')->assertDontSee('Rejected Student');
    }

    public function test_filters_search_profiles_organizers_and_statuses_use_the_same_attendance_dataset(): void
    {
        $project = $this->project('Alpha activity');
        $other = $this->project('Beta activity', 'college_department');
        $alice = $this->participant('Alice Student', ['id_number' => '000123', 'program' => 'Bachelor of Science in Information Technology', 'affiliation' => 'College of Engineering and Computer Studies']);
        $this->record($this->attendanceSession($project), $alice, ['status' => 'valid']);
        $this->record($this->attendanceSession($other), $this->participant('Bert Alumnus', ['program' => 'BSCE', 'participant_type' => 'alumni']), ['attendance_source' => 'manual_csv']);
        $this->staff();
        foreach ([['program' => 'BSIT'], ['department' => 'College of Engineering and Computer Studies', 'program' => 'Bachelor of Science in Information Technology'], ['q' => '000123'], ['q' => 'ALICE'], ['q' => 'Alpha activity'], ['participant_type' => 'student', 'source' => 'qr', 'status' => 'attended'], ['project' => $project]] as $filters) {
            $response = $this->get(route('attendance.index', $filters + ['view' => 'participants']))->assertOk()->assertSee('Alice Student')->assertDontSee('Bert Alumnus');
            $this->assertSame(1, $response->viewData('rows')->total());
        }
        $initiator = DB::table('projects')->where('id', $other)->value('created_by');
        $this->get(route('attendance.index', ['view' => 'participants', 'initiator' => $initiator]))->assertOk()->assertSee('Bert Alumnus')->assertDontSee('Alice Student');
    }

    public function test_dates_follow_sessions_even_when_proposals_and_record_updates_are_in_other_years(): void
    {
        $project = $this->project();
        $this->record($this->attendanceSession($project), $this->participant('Current session'), ['updated_at' => '2027-09-01 10:00:00']);
        $this->record($this->attendanceSession($project, '2025-11-10 08:00:00'), $this->participant('Old session'));
        $this->external($project, null, 'Legacy paper attendee', ['attendance_recorded_at' => '2026-11-12 10:00:00']);
        $this->staff();
        $response = $this->get(route('attendance.index', ['view' => 'participants', 'from' => '2026-11-01', 'to' => '2026-11-30']))->assertOk()
            ->assertSee('Current session')->assertSee('Legacy paper attendee')->assertDontSee('Old session');
        $this->assertSame(2, $response->viewData('rows')->total());
        $this->get(route('attendance.index', ['view' => 'participants', 'ay' => '2025-2026']))->assertOk()->assertSee('Old session')->assertDontSee('Current session');
        $this->assertSame(3, $this->get(route('attendance.index', ['view' => 'participants', 'ay' => '']))->assertOk()->viewData('rows')->total());
    }

    public function test_missing_profiles_and_accountless_records_remain_visible_with_explicit_labels(): void
    {
        $project = $this->project();
        $session = $this->attendanceSession($project);
        $this->record($session, $this->participant('Incomplete profile', ['participant_type' => null, 'program' => null, 'affiliation' => null]));
        $this->external($project, $session, 'External attendee');
        $this->staff();
        $response = $this->get(route('attendance.index', ['view' => 'participants', 'department' => '_unspecified']))->assertOk();
        $this->assertSame(2, $response->viewData('rows')->total());
        $this->assertSame('Not specified', $response->viewData('rows')->firstWhere('name', 'External attendee')->program_label);
        $this->get(route('attendance.index', ['view' => 'participants', 'participant_type' => '_unspecified']))->assertOk()->assertSee('Incomplete profile')->assertDontSee('External attendee');
        $this->get(route('attendance.index', ['view' => 'participants', 'participant_type' => 'external_participant']))->assertOk()->assertSee('External attendee')->assertDontSee('Incomplete profile');
    }

    public function test_empty_sessions_are_visible_without_fabricated_absences_and_filtered_empty_states_are_clear(): void
    {
        $project = $this->project('Upcoming activity');
        $this->attendanceSession($project);
        $this->staff();
        $response = $this->get(route('attendance.index'))->assertOk()->assertSee('Upcoming activity')->assertSee('No attendance recorded yet');
        $this->assertSame(['activities' => 1, 'attendees' => 0, 'entries' => 0, 'completed' => 0, 'partial' => 0], $response->viewData('summary'));
        $this->get(route('attendance.activities.show', $project))->assertOk()->assertSee('No attendance matches these filters');
        $response = $this->get(route('attendance.index', ['program' => 'BSIT']))->assertOk()->assertSee('No attendance matches these filters');
        $this->assertSame(0, $response->viewData('rows')->total());
        $this->get(route('attendance.index', ['q' => 'Upcoming activity']))->assertOk()->assertSee('Upcoming activity');
    }

    public function test_search_runs_before_pagination_and_exports_include_all_matching_entries_without_writes(): void
    {
        $project = $this->project('Large activity');
        $session = $this->attendanceSession($project);
        for ($index = 1; $index <= 21; $index++) {
            $this->record($session, $this->participant(sprintf('Attendee %02d', $index)));
        }
        $external = $this->external($project, $session, '=Paper Visitor');
        $this->staff();
        $before = DB::table('attendance_records')->get()->toJson();
        $response = $this->get(route('attendance.index', ['view' => 'participants']))->assertOk();
        $this->assertSame(22, $response->viewData('rows')->total());
        $this->assertCount(15, $response->viewData('rows'));
        $this->get(route('attendance.index', ['view' => 'participants', 'q' => 'Attendee 21']))->assertOk()->assertSee('Attendee 21')->assertDontSee('Attendee 01');
        $csv = $this->get(route('attendance.activities.show', ['project' => $project, 'format' => 'csv']))->assertOk()->streamedContent();
        $lines = array_map('str_getcsv', explode("\n", trim($csv)));
        $this->assertCount(23, $lines);
        $this->assertStringContainsString("'=Paper Visitor", $csv);
        $paper = collect($lines)->first(fn ($line) => ($line[3] ?? '') === "'=Paper Visitor");
        $this->assertSame('Present', $paper[8]);
        $this->assertSame('Present', $paper[9]);
        $this->get(route('attendance.activities.show', ['project' => $project, 'format' => 'print']))->assertOk()->assertSee('Attendee 21')->assertSee('=Paper Visitor');
        $this->assertSame($before, DB::table('attendance_records')->get()->toJson());
        $this->assertDatabaseHas('project_participant_enrollments', ['id' => $external, 'attendance_check_in' => 'Present']);
    }

    public function test_history_is_scoped_to_the_selected_person_and_retains_activity_filters_on_export(): void
    {
        $project = $this->project('First activity');
        $other = $this->project('Second activity');
        $alice = $this->participant('Alice Student');
        $this->record($this->attendanceSession($project), $alice);
        $session = $this->attendanceSession($other);
        $this->record($session, $alice);
        $this->record($session, $this->participant('Unrelated attendee'));
        $this->staff();
        $response = $this->get(route('attendance.participants.show', 'account-'.$alice->id))->assertOk()->assertDontSee('Unrelated attendee');
        $this->assertSame(2, $response->viewData('rows')->total());
        $csv = $this->get(route('attendance.participants.show', ['participant' => 'account-'.$alice->id, 'project' => $other, 'format' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Second activity', $csv);
        $this->assertStringNotContainsString('First activity', $csv);
        $this->assertStringNotContainsString('Unrelated attendee', $csv);
        $this->get(route('attendance.participants.show', 'external-999'))->assertNotFound();
        $this->get(route('attendance.participants.show', 'invalid'))->assertNotFound();
    }

    public function test_filters_reject_invalid_years_dates_arrays_and_statuses(): void
    {
        $this->staff();
        foreach ([['ay' => '2026-2030'], ['ay' => 'invalid'], ['from' => '2026-11-20', 'to' => '2026-11-01'], ['from' => 'invalid'], ['status' => 'invalid'], ['source' => 'invalid'], ['view' => 'invalid'], ['q' => ['unexpected']], ['ay' => '', 'term' => 'first']] as $filters) {
            $this->getJson(route('attendance.index', $filters))->assertUnprocessable();
        }
    }

    public function test_latest_session_includes_an_empty_session_and_staff_monitoring_does_not_grant_recording_permissions(): void
    {
        $project = $this->project();
        $session = $this->attendanceSession($project);
        $this->record($session, $this->participant('Recorded attendee'));
        $this->attendanceSession($project, '2026-11-20 08:00:00');
        foreach (['celp_head', 'coordinator', 'celp_secretary'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $response = $this->get(route('attendance.index'))->assertOk();
            $this->assertSame('2026-11-20 08:00:00', $response->viewData('rows')->sole()->last_session);
            $this->post(route('student_org.attendance.store'), [])->assertForbidden();
            $this->post(route('student_org.attendance.close', $session))->assertForbidden();
            $this->post(route('student_org.attendance.confirm', $session), [])->assertForbidden();
        }
    }

    private function staff(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'coordinator']));
    }

    private function project(string $title = 'Community activity', string $role = 'student_org'): int
    {
        $owner = User::factory()->create(['role' => $role]);

        return DB::table('projects')->insertGetId(['title' => $title, 'created_by' => $owner->id, 'created_at' => '2024-06-10 08:00:00', 'updated_at' => now()]);
    }

    private function attendanceSession(int $project, string $date = '2026-11-10 08:00:00'): int
    {
        return DB::table('attendance_sessions')->insertGetId(['project_id' => $project, 'opens_at' => $date, 'closes_at' => $date, 'status' => 'closed', 'created_at' => now(), 'updated_at' => now()]);
    }

    private function participant(string $name, array $attributes = []): User
    {
        return User::factory()->create(array_merge(['name' => $name, 'role' => 'participant', 'id_number' => 'ID-'.$name, 'participant_type' => 'student', 'program' => 'BSIT', 'affiliation' => 'COECS'], $attributes));
    }

    private function record(int $session, User $participant, array $attributes = []): void
    {
        DB::table('attendance_records')->insert(array_merge(['session_id' => $session, 'user_id' => $participant->id, 'status' => 'completed', 'attendance_source' => 'qr', 'created_at' => now(), 'updated_at' => now()], $attributes));
    }

    private function external(int $project, ?int $session, string $name, array $attributes = []): int
    {
        return DB::table('project_participant_enrollments')->insertGetId(array_merge([
            'project_id' => $project, 'attendance_session_id' => $session, 'participant_name' => $name,
            'participant_id_number' => 'EXT-'.$name, 'attendance_status' => 'completed', 'attendance_check_in' => 'Present',
            'attendance_check_out' => 'Present', 'attendance_recorded_at' => now(),
        ], $attributes));
    }
}
