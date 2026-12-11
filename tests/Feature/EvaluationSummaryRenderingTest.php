<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Evaluation;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EvaluationSummaryRenderingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->withoutMiddleware(\App\Http\Middleware\EnsureMfaVerified::class);
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email')->unique(); $t->timestamp('email_verified_at')->nullable();
            $t->string('password'); $t->string('role'); $t->rememberToken(); $t->timestamps();
        });
        Schema::create('projects', function (Blueprint $t) { $t->id(); $t->string('status'); $t->timestamp('archived_at')->nullable(); $t->timestamps(); });
        Schema::create('announcements', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('created_by'); $t->unsignedBigInteger('project_id'); $t->string('title'); $t->dateTime('event_date'); $t->timestamps(); });
        Schema::create('notifications', function (Blueprint $t) { $t->string('id')->primary(); $t->string('type'); $t->morphs('notifiable'); $t->text('data'); $t->timestamp('read_at')->nullable(); $t->timestamps(); });
        foreach ([
            '2026_08_25_100000_create_evaluation_criteria_table.php',
            '2026_08_25_100001_create_evaluations_table.php',
            '2026_08_25_100002_create_evaluation_responses_table.php',
            '2026_08_25_100003_create_evaluation_response_ratings_table.php',
            '2026_11_06_000001_add_respondent_types_and_custom_evaluation_questions.php',
            '2026_11_18_000001_add_evaluation_corrections.php',
            '2026_12_08_000001_add_evaluation_form_numbers_and_private_evidence.php',
            '2026_12_08_000002_create_evaluation_criterion_selections.php',
            '2026_12_12_000001_add_evaluation_completion_review.php',
            '2026_12_12_000002_add_recoverable_evaluation_forms.php',
        ] as $migration) { (require database_path('migrations/'.$migration))->up(); }
    }

    public function test_head_can_follow_reopen_redirect_and_both_roles_can_render_the_summary(): void
    {
        $this->withoutExceptionHandling();
        $owner = User::factory()->create(['role' => 'student_org']);
        $head = User::factory()->create(['role' => 'celp_head']);
        $project = DB::table('projects')->insertGetId(['status' => 'approved']);
        $activity = Announcement::create(['created_by' => $owner->id, 'project_id' => $project, 'title' => 'Outreach summary', 'event_date' => now()->subDays(2)]);
        $evaluation = Evaluation::create(['announcement_id' => $activity->id, 'submitted_at' => now(), 'submitted_by' => $owner->id, 'expected_beneficiaries' => 1]);
        for ($i = 1; $i <= 2; $i++) {
            $response = $evaluation->responses()->create(['respondent_type' => 'beneficiary', 'source' => 'paper', 'encoded_by' => $owner->id]);
            $criterion = DB::table('evaluation_criteria')->where('respondent_type', 'beneficiary')->where('is_active', true)->value('id');
            DB::table('evaluation_response_ratings')->insert(['response_id' => $response->id, 'criterion_id' => $criterion, 'score' => 4]);
        }
        $this->actingAs($head)->post(route('evaluations.complete', $activity))->assertRedirect();
        $this->get(route('evaluations.summary', $activity))->assertOk()->assertSee('Reopen for editing');
        $this->post(route('evaluations.reopen_completed', $activity), ['reason' => 'Verify the eligible count.', 'confirm_reopen' => '1'])->assertRedirect(route('evaluations.summary', $activity));
        $this->get(route('evaluations.summary', $activity))->assertOk()->assertSee('Beneficiary counts need review.')->assertSee('Reopened By Celp Head');
        $this->actingAs($owner)->get(route('evaluations.summary', $activity))->assertOk()->assertSee('Continue encoding')->assertSee('Verify the eligible count.');
    }

    private function editableBatch(): array
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $project = DB::table('projects')->insertGetId(['status' => 'approved']);
        $activity = Announcement::create(['created_by' => $owner->id, 'project_id' => $project, 'title' => 'Manage paper forms', 'event_date' => now()->subDays(2)]);
        $evaluation = Evaluation::create(['announcement_id' => $activity->id, 'expected_beneficiaries' => 3]);
        $responses = [];
        foreach (['beneficiary', 'beneficiary', 'beneficiary', 'implementer'] as $index => $type) {
            $response = $evaluation->responses()->create(['respondent_type' => $type, 'source' => 'paper', 'encoded_by' => $owner->id]);
            $response->forceFill(['form_number' => $type === 'beneficiary' ? $index + 1 : 1])->save();
            $criterion = DB::table('evaluation_criteria')->where('respondent_type', $type)->where('is_active', true)->value('id');
            DB::table('evaluation_response_ratings')->insert(['response_id' => $response->id, 'criterion_id' => $criterion, 'score' => $index + 1]);
            $responses[] = $response;
        }
        return [$owner, $activity, $evaluation, $responses];
    }

    public function test_form_removal_is_recoverable_and_excluded_from_ratings_counts_and_custom_answers(): void
    {
        [$owner, $activity, $evaluation, $responses] = $this->editableBatch();
        $response = $responses[2];
        $response->evidence()->create(['original_name' => 'proof.png', 'file_mime' => 'image/png', 'file_size' => 3, 'file_sha256' => hash('sha256', 'abc'), 'file_data' => 'abc', 'uploaded_by' => $owner->id]);
        $question = $evaluation->customQuestions()->create(['respondent_type' => 'beneficiary', 'question' => 'Feedback', 'question_type' => 'text']);
        $response->customAnswers()->create(['question_id' => $question->id, 'answer' => 'Recoverable answer']);
        $url = route('evaluations.forms.manage', $activity);
        $payload = ['operation' => 'remove', 'respondent_type' => 'beneficiary', 'response_id' => $response->id, 'reason' => 'Duplicate paper form.', 'confirm_remove' => 1];
        $this->actingAs($owner)->post($url, array_replace($payload, ['reason' => ' ']))->assertSessionHasErrors('reason');
        $this->post($url, array_replace($payload, ['confirm_remove' => 0]))->assertSessionHasErrors('confirm_remove');
        $this->post($url, $payload)->assertRedirect()->assertSessionHas('removed_form_id', $response->id);
        $this->assertDatabaseCount('evaluation_responses', 4);
        $this->assertDatabaseCount('evaluation_response_evidence', 1);
        $this->assertDatabaseCount('evaluation_custom_answers', 1);
        $this->assertSame(2, $evaluation->responses()->where('respondent_type', 'beneficiary')->count());
        $this->assertSame(1.5, $evaluation->overallAverage('beneficiary'));
        $this->assertSame(0, $question->answers()->count());
        $service = app(\App\Services\EvaluationResultsService::class);
        $counts = (new \ReflectionMethod($service, 'responseCounts'))->invoke($service, collect([$evaluation->id]), null);
        $this->assertSame(['beneficiary' => 2, 'implementer' => 1], $counts);
        $this->get(route('evaluations.encode', ['announcement' => $activity, 'respondent_type' => 'beneficiary']))->assertOk()->assertSee('Undo removal')->assertSee('Removed forms (1)');
        $this->get(route('evaluations.responses.evidence', $response))->assertNotFound();
        $this->post($url, ['operation' => 'restore', 'respondent_type' => 'beneficiary', 'response_id' => $response->id])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2.0, $evaluation->overallAverage('beneficiary'));
        $this->assertSame(1, $question->answers()->count());
        $this->assertSame([1, 2, 3], $evaluation->responses()->where('respondent_type', 'beneficiary')->orderBy('form_number')->pluck('form_number')->all());
        $this->assertDatabaseHas('evaluation_history', ['evaluation_id' => $evaluation->id, 'action' => 'form_removed', 'reason' => 'Duplicate paper form.']);
        $this->assertDatabaseHas('evaluation_history', ['evaluation_id' => $evaluation->id, 'action' => 'form_restored']);
    }

    public function test_reorder_is_group_scoped_and_removal_renumbers_without_losing_identity(): void
    {
        [$owner, $activity, $evaluation, $responses] = $this->editableBatch();
        $url = route('evaluations.forms.manage', $activity);
        $ids = [$responses[2]->id, $responses[0]->id, $responses[1]->id];
        $this->actingAs($owner)->post($url, ['operation' => 'reorder', 'respondent_type' => 'beneficiary', 'order' => $ids])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($ids, $evaluation->responses()->where('respondent_type', 'beneficiary')->orderBy('form_number')->pluck('id')->all());
        $this->post($url, ['operation' => 'reorder', 'respondent_type' => 'beneficiary', 'order' => [$responses[0]->id, $responses[1]->id, $responses[3]->id]])->assertStatus(409);
        $this->post($url, ['operation' => 'remove', 'respondent_type' => 'implementer', 'response_id' => $responses[0]->id, 'reason' => 'Wrong group', 'confirm_remove' => 1])->assertNotFound();
        $this->post($url, ['operation' => 'remove', 'respondent_type' => 'beneficiary', 'response_id' => $responses[0]->id, 'reason' => 'Extra form', 'confirm_remove' => 1])->assertRedirect();
        $this->assertSame([$responses[2]->id, $responses[1]->id], $evaluation->responses()->where('respondent_type', 'beneficiary')->orderBy('form_number')->pluck('id')->all());
        $this->assertSame([1, 2], $evaluation->responses()->where('respondent_type', 'beneficiary')->orderBy('form_number')->pluck('form_number')->all());
        $this->assertSame(1, $responses[3]->fresh()->form_number);
        $this->post($url, ['operation' => 'reorder', 'respondent_type' => 'beneficiary', 'order' => $ids])->assertStatus(409);
    }

    public function test_form_operations_enforce_ownership_and_submission_locks(): void
    {
        [$owner, $activity, $evaluation, $responses] = $this->editableBatch();
        $url = route('evaluations.forms.manage', $activity);
        $payload = ['operation' => 'remove', 'respondent_type' => 'beneficiary', 'response_id' => $responses[0]->id, 'reason' => 'Extra form', 'confirm_remove' => 1];
        foreach (['student_org', 'participant', 'celp_head', 'coordinator', 'celp_secretary', 'csa_director'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->post($url, $payload)->assertForbidden();
        }
        $evaluation->update(['submitted_at' => now(), 'submitted_by' => $owner->id]);
        $this->actingAs($owner)->post($url, $payload)->assertForbidden();
        $this->post($url, ['operation' => 'restore', 'respondent_type' => 'beneficiary', 'response_id' => $responses[0]->id])->assertForbidden();
        $this->post($url, ['operation' => 'reorder', 'respondent_type' => 'beneficiary', 'order' => array_map(fn ($r) => $r->id, array_slice($responses, 0, 3))])->assertForbidden();
        $this->assertSame(4, $evaluation->responses()->count());
    }

    public function test_removed_forms_do_not_affect_analytics_filters_or_sort_queries(): void
    {
        [$owner, $activity, $evaluation, $responses] = $this->editableBatch();
        $this->actingAs($owner)->post(route('evaluations.forms.manage', $activity), ['operation' => 'remove', 'respondent_type' => 'beneficiary', 'response_id' => $responses[2]->id, 'reason' => 'Duplicate', 'confirm_remove' => 1])->assertRedirect();
        $service = app(\App\Services\EvaluationResultsService::class);
        $query = Announcement::query();
        (new \ReflectionMethod($service, 'applyAverageRatingFilter'))->invoke($service, $query, ['average_rating_min' => 1.8, 'average_rating_max' => null, 'respondent_type' => 'beneficiary']);
        $this->assertSame(0, $query->count());
        $query = Announcement::query();
        (new \ReflectionMethod($service, 'applyResponseRateFilter'))->invoke($service, $query, ['response_rate_min' => 90, 'response_rate_max' => null]);
        $this->assertSame(0, $query->count());
        foreach (['responses', 'average', 'response_rate', 'status'] as $sort) {
            $query = Announcement::query();
            (new \ReflectionMethod($service, 'applyOrdering'))->invoke($service, $query, ['sort' => $sort, 'direction' => 'desc', 'respondent_type' => 'beneficiary']);
            $this->assertSame([$activity->id], $query->pluck('id')->all());
        }
        $rows = collect([Announcement::with(['evaluation' => fn ($q) => $q->withCount('responses')])->findOrFail($activity->id)]);
        (new \ReflectionMethod($service, 'decorateRows'))->invoke($service, $rows, 'beneficiary');
        $this->assertSame(1.5, $rows->first()->overall_average);
        $this->assertSame(3, $evaluation->responses()->count());
    }
}
