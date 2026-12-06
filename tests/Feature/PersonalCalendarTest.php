<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class PersonalCalendarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-03 00:00:00', 'UTC'));
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-03 00:00:00', 'UTC'));
        Schema::create('users', function (Blueprint $table): void {
            $table->id(); $table->string('name'); $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable(); $table->string('password'); $table->rememberToken();
            $table->string('role'); $table->string('participant_type')->nullable(); $table->timestamps();
        });
        Schema::create('projects', function (Blueprint $table): void {
            $table->softDeletes('archived_at');
            $table->id(); $table->foreignId('created_by'); $table->string('status'); $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table): void {
            $table->string('id')->primary(); $table->string('type'); $table->morphs('notifiable');
            $table->text('data'); $table->timestamp('read_at')->nullable(); $table->timestamps();
        });
        (require database_path('migrations/2026_12_03_000003_create_personal_calendar_tables.php'))->up();
        (require database_path('migrations/2026_12_03_000004_add_reminder_sent_at_to_calendar_entries.php'))->up();
        (require database_path('migrations/2026_12_06_000001_create_calendar_theme_preferences.php'))->up();
        (require database_path('migrations/2026_12_06_000002_add_calendar_theme_crop.php'))->up();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow(); CarbonImmutable::setTestNow(); parent::tearDown();
    }

    public function test_theme_photo_is_private_and_survives_switching_themes(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'participant']);
        $other = User::factory()->create(['role' => 'participant']);
        $image = new UploadedFile(public_path('images/calendar-themes/spring.webp'), 'spring.webp', 'image/webp', null, true);
        $this->actingAs($owner)->postJson(route('calendar.theme.update'), ['theme' => 'custom', 'accent' => '#ffffff', 'photo' => $image, 'crop_x' => 32, 'crop_y' => 64, 'crop_zoom' => 1.5])->assertOk()->assertJsonPath('has_photo', true);
        $path = DB::table('calendar_theme_preferences')->where('user_id', $owner->id)->value('photo_path');
        Storage::disk('local')->assertExists($path);
        $this->postJson(route('calendar.theme.update'), ['theme' => 'summer'])->assertOk();
        $this->get(route('calendar.theme.photo'))->assertOk();
        $this->postJson(route('calendar.theme.update'), ['theme' => 'custom'])->assertOk();
        $this->assertDatabaseHas('calendar_theme_preferences', ['user_id' => $owner->id, 'crop_x' => 32, 'crop_y' => 64, 'crop_zoom' => 1.5]);
        $this->postJson(route('calendar.theme.update'), ['theme' => 'custom', 'crop_zoom' => 4])->assertUnprocessable();
        $this->postJson(route('calendar.theme.update'), ['theme' => 'custom', 'photo' => UploadedFile::fake()->createWithContent('bad.png', 'not an image')])->assertUnprocessable();
        $this->assertSame($path, DB::table('calendar_theme_preferences')->where('user_id', $owner->id)->value('photo_path'));
        $this->actingAs($other)->get(route('calendar.theme.photo'))->assertNotFound();
    }

    public static function roles(): array
    {
        return [
            ['celp_head', null], ['celp_secretary', null], ['coordinator', null], ['csa_director', null],
            ['student_org', null], ['college_department', null], ['participant', 'student'],
            ['participant', 'employee'], ['participant', 'alumni'], ['participant', 'external'], ['external_participant', null],
        ];
    }

    #[DataProvider('roles')]
    public function test_every_role_can_access_the_calendar_and_manage_its_own_schedules(string $role, ?string $type): void
    {
        $user = User::factory()->create(['role' => $role, 'participant_type' => $type]);
        $this->actingAs($user)->get(route('calendar.index'))->assertOk()->assertSee('ProjectLink calendar')
            ->assertSee('aria-label="Calendar"', false)->assertDontSee('PQARM');
        $response = $this->postJson(route('calendar.store'), $this->schedule())->assertCreated();
        $id = $response->json('entry.id');
        $this->assertDatabaseHas('calendar_entries', ['id' => $id, 'user_id' => $user->id, 'starts_at' => '2026-12-03 01:00:00', 'ends_at' => '2026-12-03 02:00:00']);
        $this->getJson(route('calendar.entries', ['from' => '2026-12-01', 'to' => '2026-12-31']))->assertOk()->assertJsonCount(1, 'entries');
        $this->putJson(route('calendar.update', $id), [...$this->schedule(), 'title' => 'Revised plan', 'version' => 1])->assertOk()->assertJsonPath('entry.version', 2);
        $this->deleteJson(route('calendar.destroy', $id), ['version' => 2])->assertNoContent();
        $this->assertDatabaseCount('calendar_entries', 0);
    }

    public function test_guests_cannot_read_or_write_personal_schedules(): void
    {
        $this->get(route('calendar.index'))->assertRedirect(route('login'));
        foreach (['calendar.entries', 'calendar.summary'] as $name) $this->getJson(route($name))->assertUnauthorized();
        $this->postJson(route('calendar.store'), $this->schedule())->assertUnauthorized();
        $this->putJson(route('calendar.update', 1), $this->schedule())->assertUnauthorized();
        $this->deleteJson(route('calendar.destroy', 1))->assertUnauthorized();
    }

    public function test_personal_entries_are_private_even_from_the_celp_head_and_cannot_be_reassigned(): void
    {
        $owner = User::factory()->create(['role' => 'participant']);
        $head = User::factory()->create(['role' => 'celp_head']);
        $entry = $this->actingAs($owner)->postJson(route('calendar.store'), [...$this->schedule(), 'user_id' => $head->id, 'version' => 99])->assertCreated()->json('entry');
        $this->assertDatabaseHas('calendar_entries', ['id' => $entry['id'], 'user_id' => $owner->id, 'version' => 1]);
        $this->actingAs($head)->getJson(route('calendar.entries', ['from' => '2026-12-01', 'to' => '2026-12-31']))->assertOk()->assertJsonCount(0, 'entries');
        $this->getJson(route('calendar.summary'))->assertOk()->assertJsonCount(0, 'entries')->assertJsonPath('today_count', 0);
        $this->putJson(route('calendar.update', $entry['id']), [...$this->schedule(), 'version' => 1])->assertNotFound();
        $this->deleteJson(route('calendar.destroy', $entry['id']), ['version' => 1])->assertNotFound();
        $this->postJson(route('calendar.store'), $this->schedule())->assertCreated();
        $this->assertDatabaseCount('calendar_entries', 2);
    }

    public function test_all_day_and_overnight_schedules_use_manila_dates_and_exclusive_end_boundaries(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'student_org']));
        $entry = $this->postJson(route('calendar.store'), [...$this->schedule(), 'start_date' => '2026-11-30', 'end_date' => '2026-12-03', 'start_time' => '', 'end_time' => '', 'all_day' => true])->assertCreated()->json('entry');
        $this->assertSame('2026-11-30', $entry['start_date']); $this->assertSame('2026-12-03', $entry['end_date']);
        $this->assertDatabaseHas('calendar_entries', ['starts_at' => '2026-11-29 16:00:00', 'ends_at' => '2026-12-03 16:00:00']);
        $this->getJson(route('calendar.entries', ['from' => '2026-12-03', 'to' => '2026-12-03']))->assertJsonCount(1, 'entries');
        $this->getJson(route('calendar.entries', ['from' => '2026-12-04', 'to' => '2026-12-04']))->assertJsonCount(0, 'entries');
        $this->postJson(route('calendar.store'), [...$this->schedule(), 'title' => 'Overnight setup', 'start_time' => '23:00', 'end_date' => '2026-12-04', 'end_time' => '00:00'])->assertCreated();
        $this->getJson(route('calendar.entries', ['from' => '2026-12-04', 'to' => '2026-12-04']))->assertJsonCount(0, 'entries');
    }

    public function test_completion_and_stale_updates_do_not_overwrite_newer_changes(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'participant']));
        $id = $this->postJson(route('calendar.store'), $this->schedule())->json('entry.id');
        $this->getJson(route('calendar.summary'))->assertJsonPath('today_count', 1)->assertJsonCount(1, 'entries');
        $this->putJson(route('calendar.update', $id), [...$this->schedule(), 'version' => 1, 'is_complete' => true])->assertOk()->assertJsonPath('entry.is_complete', true);
        $this->getJson(route('calendar.summary'))->assertJsonPath('today_count', 0)->assertJsonCount(0, 'entries');
        $this->putJson(route('calendar.update', $id), [...$this->schedule(), 'title' => 'Stale edit', 'version' => 1])->assertConflict();
        $this->deleteJson(route('calendar.destroy', $id), ['version' => 1])->assertConflict();
        $this->assertDatabaseHas('calendar_entries', ['id' => $id, 'title' => 'Planning meeting', 'version' => 2]);
        $this->putJson(route('calendar.update', $id), [...$this->schedule(), 'version' => 2, 'is_complete' => false])->assertOk()->assertJsonPath('entry.is_complete', false);
    }

    public function test_due_timed_reminders_notify_only_their_owners_once_and_reschedule_after_time_changes(): void
    {
        $owner = User::factory()->create(['role' => 'participant']);
        $other = User::factory()->create(['role' => 'celp_head']);
        $entryId = $this->actingAs($owner)->postJson(route('calendar.store'), [
            ...$this->schedule(), 'category' => 'reminder', 'start_time' => '08:00', 'end_time' => '09:00',
        ])->assertCreated()->json('entry.id');
        $otherEntryId = $this->actingAs($other)->postJson(route('calendar.store'), [
            ...$this->schedule(), 'category' => 'reminder', 'start_time' => '07:00', 'end_time' => '08:00',
        ])->assertCreated()->json('entry.id');
        $this->actingAs($owner)->postJson(route('calendar.store'), [
            ...$this->schedule(), 'title' => 'Ordinary meeting', 'start_time' => '06:00', 'end_time' => '07:00',
        ])->assertCreated();
        $this->postJson(route('calendar.store'), [
            ...$this->schedule(), 'title' => 'Completed reminder', 'category' => 'reminder',
            'start_time' => '05:00', 'end_time' => '06:00', 'is_complete' => true,
        ])->assertCreated();
        $this->postJson(route('calendar.store'), [
            ...$this->schedule(), 'title' => 'Future reminder', 'category' => 'reminder',
            'start_time' => '09:00', 'end_time' => '10:00',
        ])->assertCreated();

        $this->artisan('calendar:send-reminders')->assertSuccessful();
        $this->artisan('calendar:send-reminders')->assertSuccessful();

        $ownerNotification = $owner->notifications()->firstOrFail();
        $this->assertSame('calendar_reminder', $ownerNotification->data['category']);
        $this->assertSame($entryId, $ownerNotification->data['calendar_entry_id']);
        $this->assertSame('/calendar?date=2026-12-03&entry='.$entryId, $ownerNotification->data['url']);
        $this->assertSame(1, $owner->notifications()->count());
        $this->assertSame($otherEntryId, $other->notifications()->firstOrFail()->data['calendar_entry_id']);
        $this->assertDatabaseHas('calendar_entries', ['id' => $entryId, 'reminder_sent_at' => '2026-12-03 00:00:00']);

        $this->actingAs($owner)->putJson(route('calendar.update', $entryId), [
            ...$this->schedule(), 'category' => 'reminder', 'start_time' => '06:30', 'end_time' => '07:30', 'version' => 1,
        ])->assertOk();
        $this->artisan('calendar:send-reminders')->assertSuccessful();
        $this->assertSame(2, $owner->notifications()->count());
    }

    public function test_invalid_dates_fields_and_duplicate_entries_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'participant']));
        foreach ([['title' => '  '], ['category' => 'shared'], ['start_date' => '2026-02-30'], ['start_date' => '1899-12-31'], ['end_date' => '2026-12-02'], ['end_time' => '08:00'], ['start_time' => ''], ['notes' => str_repeat('a', 2001)], ['all_day' => ['bad']], ['category' => 'reminder', 'all_day' => true, 'start_time' => '', 'end_time' => '']] as $invalid) {
            $this->postJson(route('calendar.store'), [...$this->schedule(), ...$invalid])->assertUnprocessable();
        }
        $this->assertDatabaseCount('calendar_entries', 0);
        $this->postJson(route('calendar.store'), $this->schedule())->assertCreated();
        $this->postJson(route('calendar.store'), [...$this->schedule(), 'title' => '  PLANNING   meeting  '])->assertUnprocessable();
        $this->assertDatabaseCount('calendar_entries', 1);
        $this->getJson(route('calendar.entries', ['from' => '2026-01-01', 'to' => '2026-12-31']))->assertUnprocessable();
    }

    public function test_schedule_import_endpoints_are_unavailable(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'participant']));
        $this->get('/calendar/import')->assertNotFound();
        $this->get('/calendar/import/template')->assertNotFound();
        $this->postJson('/calendar/imports/preview', ['rows' => [$this->schedule()]])->assertNotFound();
        $this->postJson('/calendar/imports/00000000-0000-4000-8000-000000000001/confirm')->assertNotFound();
    }

    private function schedule(): array
    {
        return ['title' => 'Planning meeting', 'category' => 'meeting', 'start_date' => '2026-12-03', 'end_date' => '2026-12-03', 'start_time' => '09:00', 'end_time' => '10:00', 'all_day' => false, 'location' => 'Room 1', 'notes' => 'My private planning notes.'];
    }
}
