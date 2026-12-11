<?php

namespace Tests\Feature;

use App\Http\Controllers\EvaluationController;
use App\Models\Announcement;
use App\Models\User;
use App\Notifications\ProjectStatusChanged;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EvaluationCorrectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('email')->unique(); $t->timestamp('email_verified_at')->nullable(); $t->string('password'); $t->string('role'); $t->rememberToken(); $t->timestamps(); });
        Schema::create('projects', function (Blueprint $t) { $t->softDeletes('archived_at'); $t->id(); $t->string('status'); $t->timestamps(); });
        Schema::create('announcements', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('created_by'); $t->unsignedBigInteger('project_id'); $t->string('title'); $t->dateTime('event_date'); $t->timestamps(); });
        Schema::create('evaluations', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('announcement_id'); $t->unsignedInteger('expected_beneficiaries')->nullable(); $t->unsignedInteger('paper_beneficiary_count')->nullable(); $t->unsignedInteger('paper_implementer_count')->nullable(); $t->boolean('correction_in_progress')->default(false); $t->timestamp('submitted_at')->nullable(); $t->unsignedBigInteger('submitted_by')->nullable(); $t->timestamps(); });
        Schema::create('evaluation_responses', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('evaluation_id'); $t->string('respondent_type'); $t->timestamps(); });
        Schema::create('evaluation_history', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('evaluation_id'); $t->unsignedBigInteger('user_id')->nullable(); $t->string('action'); $t->string('reason')->nullable(); $t->unsignedInteger('beneficiary_count'); $t->unsignedInteger('implementer_count'); $t->timestamps(); });
        (require database_path('migrations/2026_12_12_000001_add_evaluation_completion_review.php'))->up();
        $this->withoutMiddleware([\App\Http\Middleware\EnsureMfaVerified::class]);
    }

    public function test_reviewers_can_accept_once_and_initiators_cannot_reopen_accepted_batches(): void
    {
        Notification::fake();
        foreach (['celp_secretary', 'coordinator', 'celp_head', 'csa_director'] as $role) {
            [$owner, $activity, $batch] = $this->submittedBatch();
            $reviewer = User::factory()->create(['role' => $role]);
            $this->actingAs($reviewer)->post(route('evaluations.complete', $activity))->assertRedirect();
            $evaluation = \App\Models\Evaluation::findOrFail($batch);
            $this->assertSame('completed', $evaluation->status());
            $this->assertSame($reviewer->id, $evaluation->completed_by);
            $this->assertNotNull($evaluation->completed_at);
            $this->assertDatabaseHas('evaluation_history', ['evaluation_id' => $batch, 'action' => 'completed', 'user_id' => $reviewer->id]);
            $this->post(route('evaluations.complete', $activity))->assertStatus(409);
            $this->actingAs($owner)->post(route('evaluations.reopen', $activity), ['reason' => 'Edit accepted batch'])->assertForbidden();
            $this->post(route('evaluations.complete', $activity))->assertForbidden();
            Notification::assertSentTo($owner, ProjectStatusChanged::class);
        }
    }

    public function test_revision_resubmission_and_completion_preserve_forms_and_acceptance_history(): void
    {
        Notification::fake();
        [$owner, $activity, $batch] = $this->submittedBatch();
        $reviewer = User::factory()->create(['role' => 'celp_head']);
        $this->actingAs($reviewer)->post(route('evaluations.return_for_correction', $activity), ['reason' => '   '])->assertSessionHasErrors('reason');
        $this->post(route('evaluations.return_for_correction', $activity), ['reason' => 'Form 1: attach proof. Form 2: verify the paper rating.'])->assertRedirect();
        $this->post(route('evaluations.return_for_correction', $activity), ['reason' => 'Duplicate'])->assertForbidden();
        $this->post(route('evaluations.complete', $activity))->assertStatus(409);
        $this->assertSame('correction', \App\Models\Evaluation::findOrFail($batch)->status());
        $this->assertDatabaseCount('evaluation_responses', 1);
        $this->assertDatabaseHas('evaluations', ['id' => $batch, 'submitted_by' => $owner->id]);
        $this->actingAs($owner)->post(route('evaluations.finish', $activity))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('submitted', \App\Models\Evaluation::findOrFail($batch)->status());
        $this->actingAs($reviewer)->post(route('evaluations.complete', $activity))->assertRedirect();
        $this->post(route('evaluations.return_for_correction', $activity), ['reason' => 'Additional proof needed.'])->assertForbidden();
        $this->assertNotNull(\App\Models\Evaluation::findOrFail($batch)->completed_at);
        $this->assertDatabaseHas('evaluations', ['id' => $batch, 'completed_by' => $reviewer->id, 'correction_in_progress' => false]);
        $this->assertDatabaseHas('evaluation_history', ['evaluation_id' => $batch, 'action' => 'completed']);
        $this->assertDatabaseHas('evaluation_history', ['evaluation_id' => $batch, 'action' => 'resubmitted']);
        $this->assertDatabaseCount('evaluation_responses', 1);
    }

    public function test_completed_and_pending_filters_use_distinct_review_states(): void
    {
        Notification::fake();
        [$owner, $activity, $batch] = $this->submittedBatch();
        [, $pendingActivity] = $this->submittedBatch();
        $reviewer = User::factory()->create(['role' => 'celp_secretary']);
        $this->actingAs($reviewer)->post(route('evaluations.complete', $activity))->assertRedirect();
        $service = app(\App\Services\EvaluationResultsService::class);
        $method = new \ReflectionMethod($service, 'applyStatusFilter');
        $completed = Announcement::query();
        $method->invoke($service, $completed, 'completed');
        $this->assertSame([$activity], $completed->pluck('id')->all());
        $pending = Announcement::query();
        $method->invoke($service, $pending, 'submitted');
        $this->assertSame([$pendingActivity], $pending->pluck('id')->all());
        $evaluation = \App\Models\Evaluation::findOrFail($batch);
        $html = view('partials.evaluation_review_actions', ['reviewActivity' => Announcement::findOrFail($activity), 'reviewEvaluation' => $evaluation])->render();
        $this->assertStringContainsString('Editing locked', $html);
        $this->assertStringNotContainsString('Request revision', $html);
        $this->assertStringNotContainsString('Mark completed', $html);
    }

    public function test_reopen_requests_require_celp_decisions_and_preserve_submission_until_approved(): void
    {
        Notification::fake();
        foreach (['celp_head', 'coordinator', 'celp_secretary'] as $role) {
            [$owner, $activity, $batch] = $this->submittedBatch();
            $reviewer = User::factory()->create(['role' => $role]);
            $otherReviewer = User::factory()->create(['role' => 'celp_secretary']);
            $this->actingAs($owner)->post(route('evaluations.reopen', $activity), ['reason' => '   '])->assertSessionHasErrors('reason');
            $submittedAt = \App\Models\Evaluation::findOrFail($batch)->submitted_at;
            $this->post(route('evaluations.reopen', $activity), ['reason' => 'Missing proof'])->assertRedirect(route('evaluations.summary', $activity));
            $evaluation = \App\Models\Evaluation::findOrFail($batch);
            $pending = $evaluation->pendingReopenRequest();
            $this->assertNotNull($pending);
            $this->assertSame('submitted', $evaluation->status());
            $this->assertTrue($submittedAt->equalTo($evaluation->submitted_at));
            $this->assertFalse($evaluation->correction_in_progress);
            Notification::assertSentTo($reviewer, ProjectStatusChanged::class);
            Notification::assertSentTo($otherReviewer, ProjectStatusChanged::class);
            $this->post(route('evaluations.reopen', $activity), ['reason' => 'Duplicate'])->assertStatus(409);
            $decision = ['request_id' => $pending->id, 'decision' => 'decline', 'reason' => 'Evidence is already complete.'];
            $this->post(route('evaluations.reopen_decision', $activity), $decision)->assertForbidden();
            $csa = User::factory()->create(['role' => 'csa_director']);
            $this->actingAs($csa)->post(route('evaluations.reopen_decision', $activity), $decision)->assertForbidden();
            $this->actingAs($reviewer)->post(route('evaluations.complete', $activity))->assertStatus(409);
            $this->post(route('evaluations.reopen_decision', $activity), array_replace($decision, ['reason' => ' ']))->assertSessionHasErrors('reason');
            $this->post(route('evaluations.reopen_decision', $activity), $decision)->assertRedirect();
            $evaluation->refresh();
            $this->assertNull($evaluation->pendingReopenRequest());
            $this->assertSame('submitted', $evaluation->status());
            Notification::assertSentTo($owner, ProjectStatusChanged::class);
            $this->post(route('evaluations.reopen_decision', $activity), $decision)->assertStatus(409);
            $this->actingAs($owner)->post(route('evaluations.reopen', $activity), ['reason' => 'New proof received'])->assertRedirect();
            $newPending = $evaluation->pendingReopenRequest();
            $this->actingAs($reviewer)->post(route('evaluations.reopen_decision', $activity), array_replace($decision, ['decision' => 'approve']))->assertStatus(409);
            $this->post(route('evaluations.reopen_decision', $activity), ['request_id' => $newPending->id, 'decision' => 'approve', 'reason' => 'Attach the new proof.'])->assertRedirect();
            $this->actingAs($otherReviewer)->post(route('evaluations.reopen_decision', $activity), ['request_id' => $newPending->id, 'decision' => 'decline', 'reason' => 'Stale decision'])->assertStatus(409);
            $this->assertSame('correction', $evaluation->refresh()->status());
            $this->assertDatabaseHas('evaluation_history', ['evaluation_id' => $batch, 'action' => 'reopen_declined']);
            $this->assertDatabaseHas('evaluation_history', ['evaluation_id' => $batch, 'action' => 'reopen_approved']);
        }
    }

    public function test_only_head_can_reopen_completed_evaluations_with_a_reason_and_confirmation(): void
    {
        Notification::fake();
        [$owner, $activity, $batch] = $this->submittedBatch();
        $head = User::factory()->create(['role' => 'celp_head']);
        $secretary = User::factory()->create(['role' => 'celp_secretary']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $this->actingAs($secretary)->post(route('evaluations.complete', $activity))->assertRedirect();
        $url = route('evaluations.reopen_completed', $activity);
        $payload = ['reason' => 'Verify the eligible count and remove a duplicate form.', 'confirm_reopen' => '1'];
        foreach ([$owner, $secretary, $coordinator, User::factory()->create(['role' => 'csa_director']), User::factory()->create(['role' => 'participant'])] as $user) {
            $this->actingAs($user)->post($url, $payload)->assertForbidden();
            $html = view('partials.evaluation_review_actions', ['reviewActivity' => Announcement::findOrFail($activity), 'reviewEvaluation' => \App\Models\Evaluation::findOrFail($batch)])->render();
            $this->assertStringNotContainsString('Reopen for editing', $html);
        }
        $this->actingAs($head)->post($url, ['reason' => ' ', 'confirm_reopen' => '1'])->assertSessionHasErrors('reason');
        $this->post($url, ['reason' => 'Missing confirmation'])->assertSessionHasErrors('confirm_reopen');
        $this->assertNotNull(\App\Models\Evaluation::findOrFail($batch)->completed_at);
        $html = view('partials.evaluation_review_actions', ['reviewActivity' => Announcement::findOrFail($activity), 'reviewEvaluation' => \App\Models\Evaluation::findOrFail($batch)])->render();
        $this->assertStringContainsString('Reopen for editing', $html);
        $this->post($url, $payload)->assertRedirect(route('evaluations.summary', $activity));
        $evaluation = \App\Models\Evaluation::findOrFail($batch);
        $this->assertSame('correction', $evaluation->status());
        $this->assertNull($evaluation->submitted_at);
        $this->assertNull($evaluation->completed_at);
        $this->assertNull($evaluation->completed_by);
        $this->assertSame($owner->id, $evaluation->submitted_by);
        $this->assertDatabaseCount('evaluation_responses', 1);
        $this->assertDatabaseHas('evaluation_history', ['evaluation_id' => $batch, 'action' => 'completed', 'user_id' => $secretary->id]);
        $this->assertDatabaseHas('evaluation_history', ['evaluation_id' => $batch, 'action' => 'reopened_by_celp_head', 'user_id' => $head->id, 'reason' => $payload['reason']]);
        foreach ([$owner, $secretary, $coordinator] as $recipient) {
            Notification::assertSentTo($recipient, ProjectStatusChanged::class, fn ($notification) => $notification->title === 'Completed evaluation reopened by CELP Head');
        }
        $this->post($url, $payload)->assertStatus(409);
        $this->actingAs($owner)->post(route('evaluations.paper-counts', $activity), ['paper_beneficiary_count' => 1, 'paper_implementer_count' => 0])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('evaluations.finish', $activity))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('submitted', $evaluation->refresh()->status());
        $this->actingAs($head)->post($url, $payload)->assertStatus(409);
        $this->actingAs($secretary)->post(route('evaluations.complete', $activity))->assertRedirect();
        $this->assertSame('completed', $evaluation->refresh()->status());
        $this->assertSame(2, $evaluation->history()->where('action', 'completed')->count());
    }

    private function submittedBatch(): array
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $project = DB::table('projects')->insertGetId(['status' => 'approved']);
        $activity = DB::table('announcements')->insertGetId(['created_by' => $owner->id, 'project_id' => $project, 'title' => 'Evaluation review', 'event_date' => now()->subDay()]);
        $batch = DB::table('evaluations')->insertGetId(['announcement_id' => $activity, 'submitted_at' => now(), 'submitted_by' => $owner->id]);
        DB::table('evaluation_responses')->insert(['evaluation_id' => $batch, 'respondent_type' => 'beneficiary']);
        return [$owner, $activity, $batch];
    }

    public function test_owner_can_reopen_and_resubmit_without_losing_responses(): void
    {
        Notification::fake();
        $owner = User::factory()->create(['role' => 'student_org']);
        $project = DB::table('projects')->insertGetId(['status' => 'approved']);
        $activity = DB::table('announcements')->insertGetId(['created_by' => $owner->id, 'project_id' => $project, 'title' => 'Activity', 'event_date' => now()->subDay()]);
        $batch = DB::table('evaluations')->insertGetId(['announcement_id' => $activity, 'submitted_at' => now(), 'submitted_by' => $owner->id]);
        DB::table('evaluation_responses')->insert(['evaluation_id' => $batch, 'respondent_type' => 'beneficiary']);

        $this->actingAs($owner)->post(route('evaluations.reopen', $activity), ['reason' => 'More forms received'])->assertRedirect();
        $this->assertNotNull(\App\Models\Evaluation::findOrFail($batch)->submitted_at);
        $this->post(route('evaluations.paper-counts', $activity), ['paper_beneficiary_count' => 20])->assertForbidden();
        $pending = \App\Models\Evaluation::findOrFail($batch)->pendingReopenRequest();
        $reviewer = User::factory()->create(['role' => 'celp_secretary']);
        $this->actingAs($reviewer)->post(route('evaluations.reopen_decision', $activity), [
            'request_id' => $pending->id, 'decision' => 'approve', 'reason' => 'Add the missing forms.',
        ])->assertRedirect();
        $this->assertDatabaseHas('evaluations', ['id' => $batch, 'submitted_at' => null, 'correction_in_progress' => true]);
        $this->assertDatabaseHas('evaluation_history', ['evaluation_id' => $batch, 'action' => 'reopen_requested', 'reason' => 'More forms received', 'beneficiary_count' => 1]);
        $this->assertDatabaseHas('evaluation_history', ['evaluation_id' => $batch, 'action' => 'reopen_approved', 'user_id' => $reviewer->id]);
        $this->assertDatabaseCount('evaluation_responses', 1);
        $this->actingAs($owner)->post(route('evaluations.paper-counts', $activity), ['paper_beneficiary_count' => 20, 'paper_implementer_count' => 0])->assertRedirect();
        $this->actingAs($owner)->post(route('evaluations.finish', $activity), ['confirm_incomplete' => '1'])->assertRedirect();
        $this->assertDatabaseHas('evaluations', ['id' => $batch, 'paper_beneficiary_count' => 20, 'correction_in_progress' => false]);
        $this->assertDatabaseHas('evaluation_history', ['evaluation_id' => $batch, 'action' => 'resubmitted', 'beneficiary_count' => 1]);
    }

    public function test_original_submitter_can_reopen_and_continue_a_correction(): void
    {
        Notification::fake();
        $owner = User::factory()->create(['role' => 'student_org']);
        $submitter = User::factory()->create(['role' => 'student_org']);
        $project = DB::table('projects')->insertGetId(['status' => 'approved']);
        $activity = DB::table('announcements')->insertGetId(['created_by' => $owner->id, 'project_id' => $project, 'title' => 'Activity', 'event_date' => now()->subDay()]);
        $batch = DB::table('evaluations')->insertGetId([
            'announcement_id' => $activity,
            'submitted_at' => now(),
            'submitted_by' => $submitter->id,
        ]);
        DB::table('evaluation_responses')->insert(['evaluation_id' => $batch, 'respondent_type' => 'beneficiary']);

        $this->actingAs($submitter)->post(route('evaluations.reopen', $activity), ['reason' => 'The paper batch was incomplete'])->assertRedirect();
        $pending = \App\Models\Evaluation::findOrFail($batch)->pendingReopenRequest();
        $reviewer = User::factory()->create(['role' => 'coordinator']);
        $this->actingAs($reviewer)->post(route('evaluations.reopen_decision', $activity), [
            'request_id' => $pending->id, 'decision' => 'approve', 'reason' => 'Complete the paper batch.',
        ])->assertRedirect();
        $this->assertDatabaseHas('evaluations', [
            'id' => $batch,
            'submitted_at' => null,
            'submitted_by' => $submitter->id,
            'correction_in_progress' => true,
        ]);

        $this->actingAs($submitter)->post(route('evaluations.paper-counts', $activity), [
            'paper_beneficiary_count' => 21,
        ])->assertRedirect();
    }

    public function test_incomplete_batch_requires_explicit_confirmation(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $project = DB::table('projects')->insertGetId(['status' => 'approved']);
        $activity = DB::table('announcements')->insertGetId(['created_by' => $owner->id, 'project_id' => $project, 'title' => 'Activity', 'event_date' => now()->subDay()]);
        $batch = DB::table('evaluations')->insertGetId([
            'announcement_id' => $activity,
            'paper_beneficiary_count' => 21,
            'correction_in_progress' => true,
            'submitted_by' => $owner->id,
        ]);
        DB::table('evaluation_responses')->insert(['evaluation_id' => $batch, 'respondent_type' => 'beneficiary']);

        $this->actingAs($owner)
            ->post(route('evaluations.finish', $activity))
            ->assertRedirect()
            ->assertSessionHasErrors('batch');
        $this->assertDatabaseHas('evaluations', ['id' => $batch, 'submitted_at' => null, 'correction_in_progress' => true]);

        $this->actingAs($owner)
            ->post(route('evaluations.finish', $activity), ['confirm_incomplete' => '1'])
            ->assertRedirect();
        $this->assertDatabaseHas('evaluations', ['id' => $batch, 'correction_in_progress' => false]);
    }

    public function test_other_organization_cannot_reopen_a_batch(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $other = User::factory()->create(['role' => 'student_org']);
        $project = DB::table('projects')->insertGetId(['status' => 'approved']);
        $activity = DB::table('announcements')->insertGetId(['created_by' => $owner->id, 'project_id' => $project, 'title' => 'Activity', 'event_date' => now()->subDay()]);
        DB::table('evaluations')->insert(['announcement_id' => $activity, 'submitted_at' => now(), 'submitted_by' => $owner->id]);
        $this->actingAs($other)->post(route('evaluations.reopen', $activity), ['reason' => 'Correction'])->assertForbidden();
        $this->assertDatabaseCount('evaluation_history', 0);
    }

    public function test_oversight_reviewer_can_return_a_submitted_batch_and_notify_the_initiator(): void
    {
        Notification::fake();

        $owner = User::factory()->create(['role' => 'student_org']);
        $reviewer = User::factory()->create(['role' => 'celp_secretary']);
        $project = DB::table('projects')->insertGetId(['status' => 'approved']);
        $activity = DB::table('announcements')->insertGetId([
            'created_by' => $owner->id,
            'project_id' => $project,
            'title' => 'Activity',
            'event_date' => now()->subDay(),
        ]);
        $batch = DB::table('evaluations')->insertGetId([
            'announcement_id' => $activity,
            'submitted_at' => now(),
            'submitted_by' => $owner->id,
        ]);
        DB::table('evaluation_responses')->insert([
            'evaluation_id' => $batch,
            'respondent_type' => 'beneficiary',
        ]);

        $this->actingAs($reviewer)
            ->post(route('evaluations.return_for_correction', $activity), [
                'reason' => 'Please correct the beneficiary totals.',
            ])
            ->assertRedirect(route('evaluations.summary', $activity));

        $this->assertDatabaseHas('evaluations', [
            'id' => $batch,
            'submitted_at' => null,
            'submitted_by' => $owner->id,
            'correction_in_progress' => true,
        ]);
        $this->assertDatabaseHas('evaluation_history', [
            'evaluation_id' => $batch,
            'user_id' => $reviewer->id,
            'action' => 'returned_for_correction',
            'reason' => 'Please correct the beneficiary totals.',
            'beneficiary_count' => 1,
        ]);
        $this->assertDatabaseCount('evaluation_responses', 1);

        Notification::assertSentTo($owner, ProjectStatusChanged::class, function (ProjectStatusChanged $notification): bool {
            return $notification->title === 'Evaluation returned for correction'
                && str_contains($notification->body, 'Please correct the beneficiary totals.')
                && $notification->category === 'evaluation_updates';
        });
    }

    public function test_return_for_correction_requires_a_reason_and_is_reviewer_only(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $project = DB::table('projects')->insertGetId(['status' => 'approved']);
        $activity = DB::table('announcements')->insertGetId([
            'created_by' => $owner->id,
            'project_id' => $project,
            'title' => 'Activity',
            'event_date' => now()->subDay(),
        ]);
        $batch = DB::table('evaluations')->insertGetId([
            'announcement_id' => $activity,
            'submitted_at' => now(),
            'submitted_by' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->post(route('evaluations.return_for_correction', $activity), ['reason' => 'Correction'])
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'celp_head']))
            ->post(route('evaluations.return_for_correction', $activity), ['reason' => '   '])
            ->assertSessionHasErrors('reason');

        $this->assertNotNull(DB::table('evaluations')->where('id', $batch)->value('submitted_at'));
        $this->assertDatabaseHas('evaluations', ['id' => $batch, 'correction_in_progress' => false]);
        $this->assertDatabaseCount('evaluation_history', 0);
    }

    public function test_summary_blade_compiles_to_valid_php(): void
    {
        $compiled = app('blade.compiler')->compileString(file_get_contents(resource_path('views/evaluations/summary.blade.php')));
        $this->assertNotEmpty(token_get_all($compiled, TOKEN_PARSE));
    }

    public function test_activity_owner_can_view_summary_when_database_returns_owner_id_as_string(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $announcement = new Announcement;
        $announcement->setRawAttributes(['created_by' => (string) $owner->id]);

        $method = new \ReflectionMethod(EvaluationController::class, 'canManageEvaluation');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke(new EvaluationController, $owner, $announcement));
    }
}
