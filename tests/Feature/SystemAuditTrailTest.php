<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SystemAuditTrailTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('role')->default('participant');
            $table->boolean('must_change_password')->default(false);
            $table->timestamp('mfa_enabled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('notifiable_type');
            $table->unsignedBigInteger('notifiable_id');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['notifiable_type', 'notifiable_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name');
            $table->string('actor_role')->nullable();
            $table->string('action');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label')->nullable();
            $table->text('summary');
            $table->json('context')->nullable();
            $table->timestamps();
        });
    }

    public function test_celp_head_audit_trail_counts_and_filters_every_event(): void
    {
        $head = User::factory()->create(['role' => 'celp_head']);

        $this->record($head, 'account.created', 'Created an account.');
        $this->record($head, 'project.advanced', 'Advanced a project.');
        $this->record($head, 'workflow.assignment_changed', 'Changed a workflow assignment.');
        $this->record($head, 'evaluation_results.exported', 'Exported evaluation results.', [
            'format' => 'docx',
            'scope' => 'filtered_results',
            'filters' => ['ay' => 'all', 'term' => null, 'sort' => 'date', 'direction' => 'desc'],
        ]);

        $this->actingAs($head)
            ->get(route('audit.index'))
            ->assertOk()
            ->assertSee('4 entries')
            ->assertSee('Other')
            ->assertSee('evaluation_results.exported')
            ->assertSee('Active filters')
            ->assertSee('Academic year')
            ->assertSee('Target / subject')
            ->assertSee('<table class="al-table">', false)
            ->assertDontSee('>Audit Center</a>', false)
            ->assertDontSee('"ay":"all"', false)
            ->assertDontSee('class="al-chips"', false);

        $this->actingAs($head)
            ->get(route('audit.index', ['scope' => 'other']))
            ->assertOk()
            ->assertSee('1 entry')
            ->assertSee('evaluation_results.exported')
            ->assertDontSee('account.created');
    }

    public function test_non_celp_head_cannot_open_the_system_audit_trail(): void
    {
        $director = User::factory()->create(['role' => 'csa_director']);

        $this->actingAs($director)
            ->get(route('audit.index'))
            ->assertForbidden();
    }

    public function test_role_category_search_and_inclusive_dates_work_together_across_pages(): void
    {
        $head = User::factory()->create(['role' => 'celp_head']);
        $actor = User::factory()->create(['role' => 'coordinator']);
        foreach (range(1, 12) as $number) {
            AuditLog::forceCreate([
                'actor_id' => $actor->id, 'actor_name' => $actor->name, 'actor_role' => 'coordinator',
                'action' => 'project.advanced', 'summary' => 'Matching outreach '.$number,
                'created_at' => $number === 1 ? '2026-12-01 00:00:00' : '2026-12-11 23:59:59',
            ]);
        }
        // Filters use the role recorded with the event, even if the actor changes roles.
        $actor->update(['role' => 'celp_secretary']);
        $this->record($head, 'project.advanced', 'Matching outreach wrong role');
        $this->record($actor, 'account.created', 'Matching outreach wrong category');
        AuditLog::forceCreate([
            'actor_name' => 'Outside range', 'actor_role' => 'coordinator',
            'action' => 'project.advanced', 'summary' => 'Matching outreach outside range',
            'created_at' => '2026-12-12 00:00:00',
        ]);
        $filters = ['q' => 'outreach', 'scope' => 'project', 'role' => 'coordinator', 'from' => '2026-12-01', 'to' => '2026-12-11'];
        $response = $this->actingAs($head)->get(route('audit.index', $filters))->assertOk()
            ->assertSee('CELP Coordinator')->assertSee('Apply filters')
            ->assertViewHas('entries', fn ($entries) => $entries->total() === 12 && $entries->count() === 10);
        parse_str(parse_url($response->viewData('entries')->nextPageUrl(), PHP_URL_QUERY), $next);
        foreach ($filters as $key => $value) {
            $this->assertSame($value, $next[$key]);
        }
        $this->get(route('audit.index', $filters + ['page' => 2]))->assertOk()
            ->assertViewHas('entries', fn ($entries) => $entries->count() === 2);
        $this->get(route('audit.index'))->assertOk()
            ->assertViewHas('entries', fn ($entries) => $entries->total() === 15);
    }

    public function test_date_filters_allow_single_boundaries_and_reject_invalid_ranges(): void
    {
        $head = User::factory()->create(['role' => 'celp_head']);
        $this->actingAs($head);
        $this->get(route('audit.index', ['from' => '2026-12-01']))->assertOk();
        $this->get(route('audit.index', ['to' => '2026-12-11']))->assertOk();
        $this->getJson(route('audit.index', ['from' => '2026-12-11', 'to' => '2026-12-01']))
            ->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->from(route('audit.index'))->get(route('audit.index', ['from' => '2026-12-11', 'to' => '2026-12-01']))
            ->assertRedirect(route('audit.index'))->assertSessionHasErrors('to');
        $this->get(route('audit.index'))->assertSee('The To date must be on or after the From date.');
        $this->getJson(route('audit.index', ['from' => '2026-02-30']))->assertUnprocessable()->assertJsonValidationErrors('from');
        $this->getJson(route('audit.index', ['role' => 'invalid-role']))->assertUnprocessable()->assertJsonValidationErrors('role');
    }

    public function test_action_search_remains_grouped_with_role_and_date_filters(): void
    {
        $head = User::factory()->create(['role' => 'celp_head']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $this->record($head, 'account.created', 'Unrelated description');
        $this->record($coordinator, 'account.created', 'Unrelated description');
        $this->actingAs($head)->get(route('audit.index', ['q' => 'ACCOUNT.CREATED', 'role' => 'coordinator']))
            ->assertOk()->assertViewHas('entries', fn ($entries) => $entries->total() === 1 && $entries->first()->actor_id === $coordinator->id);
        $this->get(route('audit.index', ['q' => 'missing text']))->assertOk()->assertSee('No entries match this search or filter.');
    }

    private function record(User $actor, string $action, string $summary, array $context = ['source' => 'test']): void
    {
        AuditLog::create([
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'actor_role' => $actor->role,
            'action' => $action,
            'summary' => $summary,
            'context' => $context,
        ]);
    }
}
