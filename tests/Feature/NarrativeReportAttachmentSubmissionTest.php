<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\NarrativeReport;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class NarrativeReportAttachmentSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_initiator_can_submit_a_completed_narrative_report_template_without_duplicate_text_fields(): void
    {
        $initiator = User::factory()->create([
            'role' => 'student_org',
            'username' => 'narrative-upload-'.Str::lower(Str::random(10)),
        ]);
        $project = Project::create([
            'title' => 'Attachment-only narrative project',
            'description' => 'Completed outreach project.',
            'created_by' => $initiator->id,
            'status' => 'csa_cleared',
        ]);
        $announcement = Announcement::create([
            'project_id' => $project->id,
            'created_by' => $initiator->id,
            'title' => 'Attachment-only completed activity',
            'description' => 'Completed activity.',
            'category' => 'Volunteer recruitment',
            'status' => 'published',
            'slots_needed' => 10,
            'event_date' => now()->subDay(),
            'completed_at' => now()->subHour(),
            'completed_by' => $initiator->id,
        ]);

        $this->actingAs($initiator)
            ->post(route('narrative_reports.store', $announcement), [
                'action' => 'submit',
                'attachments' => [UploadedFile::fake()->createWithContent('completed-narrative.pdf', '%PDF-1.4 completed report template')],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $report = NarrativeReport::query()->with('attachments')->firstOrFail();
        $this->assertSame(NarrativeReport::STATUS_SUBMITTED, $report->status);
        $this->assertNull($report->narrative);
        $this->assertNull($report->outcomes);
        $this->assertCount(1, $report->attachments);
        $this->assertSame('completed-narrative.pdf', $report->attachments->first()->original_name);
    }
}
