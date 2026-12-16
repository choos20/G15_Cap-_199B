<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\NarrativeCertificate;
use App\Models\NarrativeReport;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class NarrativeReportCertificateUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_celp_head_uploads_the_annual_certificate_and_sends_it_to_the_initiator(): void
    {
        $initiator = $this->user('student_org');
        $head = $this->user('celp_head');
        DB::table('workflow_stage_assignments')->where('stage', 'celp_head')->update(['user_id' => $head->id]);

        $project = Project::create([
            'title' => 'Narrative certificate project',
            'description' => 'Project used for the narrative certificate workflow.',
            'created_by' => $initiator->id,
            'status' => 'csa_cleared',
        ]);
        $activities = collect([1, 2])->map(function (int $number) use ($project, $initiator): Announcement {
            return Announcement::create([
                'project_id' => $project->id,
                'created_by' => $initiator->id,
                'title' => 'Approved activity '.$number,
                'description' => 'Approved activity.',
                'category' => 'Volunteer recruitment',
                'status' => 'published',
                'slots_needed' => 10,
            ]);
        });
        $activities->each(fn (Announcement $activity) => NarrativeReport::create([
            'announcement_id' => $activity->id,
            'initiator_id' => $initiator->id,
            'academic_year' => '2026-2027',
            'term' => 'first',
            'status' => 'certificate_eligible',
            'narrative' => 'Approved narrative.',
            'outcomes' => 'Approved outcomes.',
        ]));

        $fileBytes = "%PDF-1.4\nprepared certificate";
        $response = $this->actingAs($head)->post(
            route('narrative_reports.head.issue_certificate', $activities->first()),
            ['certificate' => UploadedFile::fake()->createWithContent('prepared-annual-certificate.pdf', $fileBytes)]
        );

        $response->assertRedirect();
        $certificate = NarrativeCertificate::query()->firstOrFail();
        $this->assertSame('prepared-annual-certificate.pdf', $certificate->original_name);
        $this->assertSame(strlen($fileBytes), (int) $certificate->file_size);
        $this->assertSame($fileBytes, $certificate->file_data);
        $this->assertDatabaseCount('narrative_certificate_activities', 2);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('narrative_reports', ['status' => 'certificate_issued']);

        $this->actingAs($initiator)
            ->get(route('narrative_reports.certificates.preview', $certificate))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_celp_head_must_upload_a_certificate_before_issuing_one(): void
    {
        $initiator = $this->user('student_org');
        $head = $this->user('celp_head');
        DB::table('workflow_stage_assignments')->where('stage', 'celp_head')->update(['user_id' => $head->id]);

        $project = Project::create([
            'title' => 'Narrative certificate validation project',
            'description' => 'Project used for certificate upload validation.',
            'created_by' => $initiator->id,
            'status' => 'csa_cleared',
        ]);
        $activities = collect([1, 2])->map(fn (int $number) => Announcement::create([
            'project_id' => $project->id,
            'created_by' => $initiator->id,
            'title' => 'Eligible activity '.$number,
            'status' => 'published',
            'slots_needed' => 10,
        ]));
        $activities->each(fn (Announcement $activity) => NarrativeReport::create([
            'announcement_id' => $activity->id,
            'initiator_id' => $initiator->id,
            'academic_year' => '2026-2027',
            'status' => 'certificate_eligible',
        ]));

        $this->actingAs($head)
            ->post(route('narrative_reports.head.issue_certificate', $activities->first()))
            ->assertSessionHasErrors('certificate');

        $this->assertDatabaseCount('narrative_certificates', 0);
    }

    private function user(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => true,
            'username' => 'narrative-certificate-'.Str::lower(Str::random(10)),
        ]);
    }
}
