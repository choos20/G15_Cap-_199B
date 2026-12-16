<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ActivityDirectoryFiltersTest extends TestCase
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
            $table->string('organization_name')->nullable();
            $table->timestamps();
        });
        Schema::create('projects', function (Blueprint $table) {
            $table->softDeletes('archived_at');
            $table->id();
            $table->string('title');
            $table->foreignId('created_by');
            $table->string('status');
            $table->timestamps();
        });
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id');
            $table->foreignId('created_by');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category')->nullable();
            $table->string('status');
            $table->unsignedInteger('slots_needed')->nullable();
            $table->dateTime('application_deadline')->nullable();
            $table->dateTime('event_date')->nullable();
            $table->string('event_location')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
        Schema::create('volunteer_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id');
            $table->foreignId('user_id');
            $table->string('status');
            $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_activity_directory_filters_by_status_and_event_date(): void
    {
        Carbon::setTestNow('2026-10-28 10:00:00');
        $viewer = User::factory()->create(['role' => 'celp_head']);

        $this->createActivity('Recruiting activity', now()->addDays(2), now()->addDay(), 2);
        $full = $this->createActivity('Full activity', now()->addDays(3), now()->addDay(), 1);
        DB::table('volunteer_applications')->insert([
            'announcement_id' => $full,
            'user_id' => $viewer->id,
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->createActivity('Completed activity', now()->subDay(), now()->subDays(2), 2);
        $this->createActivity('Applications closed activity', now()->addDays(4), now()->subDay(), 2);

        $this->actingAs($viewer)
            ->get(route('activities.index', [
                'status' => 'recruiting',
                'from' => now()->addDays(2)->toDateString(),
                'to' => now()->addDays(2)->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Recruiting activity')
            ->assertDontSee('Full activity')
            ->assertDontSee('Completed activity');

        $this->actingAs($viewer)
            ->get(route('activities.index', ['status' => 'full']))
            ->assertOk()
            ->assertSee('Full activity')
            ->assertDontSee('Recruiting activity');

        $this->actingAs($viewer)
            ->get(route('activities.index', ['status' => 'completed']))
            ->assertOk()
            ->assertSee('Completed activity');

        $this->actingAs($viewer)
            ->get(route('activities.index', ['status' => 'applications_closed']))
            ->assertOk()
            ->assertSee('Applications closed activity')
            ->assertDontSee('Recruiting activity');
    }

    public function test_activity_directory_uses_the_linked_project_initiator_for_organization_display_and_filter(): void
    {
        $viewer = User::factory()->create(['role' => 'celp_head']);
        $projectOwner = User::factory()->create([
            'role' => 'student_org',
            'organization_name' => 'United Balilinhon Students Association',
        ]);
        $announcementCreator = User::factory()->create([
            'role' => 'student_org',
            'organization_name' => 'Philippine Institute of Civil Engineers',
        ]);
        $projectId = DB::table('projects')->insertGetId([
            'title' => 'Bayanihan: Hope in Every Pack',
            'created_by' => $projectOwner->id,
            'status' => 'csa_cleared',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('announcements')->insert([
            'project_id' => $projectId,
            'created_by' => $announcementCreator->id,
            'title' => 'Bayanihan: Hope in Every Pack',
            'status' => 'published',
            'slots_needed' => 11,
            'event_date' => now()->addDay(),
            'published_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($viewer)
            ->get(route('activities.index'))
            ->assertOk()
            ->assertSee('United Balilinhon Students Association')
            ->assertDontSee('Philippine Institute of Civil Engineers');

        $this->get(route('activities.index', ['org' => $projectOwner->id]))
            ->assertOk()
            ->assertSee('Bayanihan: Hope in Every Pack');

        $this->get(route('activities.index', ['org' => $announcementCreator->id]))
            ->assertOk()
            ->assertDontSee('Bayanihan: Hope in Every Pack');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_date_range_accepts_either_boundary_and_includes_the_full_selected_days(): void
    {
        Carbon::setTestNow('2026-11-23 10:00:00');
        $viewer = User::factory()->create(['role' => 'celp_head']);
        $this->createActivity('Before range', Carbon::parse('2026-11-19 23:59:59'), now()->addMonth(), 2);
        $this->createActivity('Start boundary', Carbon::parse('2026-11-20 00:00:00'), now()->addMonth(), 2);
        $this->createActivity('End boundary', Carbon::parse('2026-11-25 23:59:59'), now()->addMonth(), 2);
        $this->createActivity('After range', Carbon::parse('2026-11-26 00:00:00'), now()->addMonth(), 2);
        $this->actingAs($viewer);

        foreach ([
            [['from' => '2026-11-20', 'to' => '2026-11-25'], ['End boundary', 'Start boundary']],
            [['from' => '2026-11-20'], ['After range', 'End boundary', 'Start boundary']],
            [['to' => '2026-11-25'], ['End boundary', 'Start boundary', 'Before range']],
            [['from' => '2026-11-25', 'to' => '2026-11-25'], ['End boundary']],
        ] as [$range, $expected]) {
            $this->get(route('activities.index', $range))->assertOk()->assertSessionHasNoErrors()
                ->assertViewHas('activities', fn ($activities) => $activities->pluck('title')->all() === $expected);
        }
    }

    public function test_invalid_range_returns_a_clear_error_and_preserves_the_entered_filters(): void
    {
        $viewer = User::factory()->create(['role' => 'celp_head']);
        $url = route('activities.index');
        $this->actingAs($viewer)->from($url)->get(route('activities.index', [
            'q' => 'Community outreach', 'status' => 'completed', 'from' => '2026-11-25', 'to' => '2026-11-20',
        ]))->assertRedirect($url)->assertSessionHasErrors('to')
            ->assertSessionHasInput('q', 'Community outreach')->assertSessionHasInput('from', '2026-11-25')
            ->assertSessionHasInput('to', '2026-11-20');
        $this->get($url)->assertOk()->assertSee('The To date must be on or after the From date.')
            ->assertSee('value="2026-11-25"', false)->assertSee('value="2026-11-20"', false);
    }

    private function createActivity(string $title, Carbon $eventDate, Carbon $deadline, int $slots): int
    {
        $organization = User::factory()->create([
            'role' => 'student_org',
            'organization_name' => 'Test Organization',
        ]);
        $projectId = DB::table('projects')->insertGetId([
            'title' => $title,
            'created_by' => $organization->id,
            'status' => 'csa_cleared',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('announcements')->insertGetId([
            'project_id' => $projectId,
            'created_by' => $organization->id,
            'title' => $title,
            'status' => 'published',
            'slots_needed' => $slots,
            'application_deadline' => $deadline->format('Y-m-d H:i:s'),
            'event_date' => $eventDate,
            'published_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
