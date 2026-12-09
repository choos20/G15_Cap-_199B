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
