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
                'attachments' => array_map(
                    fn (int $number) => UploadedFile::fake()->createWithContent('completed-narrative-'.$number.'.pdf', '%PDF-1.4 completed report template '.$number),
                    range(1, 5)
                ),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $report = NarrativeReport::query()->with('attachments')->firstOrFail();
        $this->assertSame(NarrativeReport::STATUS_SUBMITTED, $report->status);
        $this->assertNull($report->narrative);
        $this->assertNull($report->outcomes);
        $this->assertSame(5, $report->attachments->count());
        $this->assertSame('completed-narrative-1.pdf', $report->attachments->first()->original_name);

        $attachment = $report->attachments->first();
        $this->actingAs($initiator)
            ->get(route('narrative_reports.attachments.preview', $attachment))
            ->assertOk()
            ->assertSee('data-document-viewer', false)
            ->assertSee('completed-narrative-1.pdf');
        $this->actingAs($initiator)
            ->get(route('narrative_reports.attachments.preview.content', $attachment))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }
}
