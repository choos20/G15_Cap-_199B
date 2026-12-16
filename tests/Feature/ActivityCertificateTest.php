<?php

namespace Tests\Feature;

use App\Models\ActivityCertificate;
use App\Models\Announcement;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class ActivityCertificateTest extends TestCase
{
    use RefreshDatabase;

    public function test_initiator_can_issue_a_certificate_to_an_approved_attending_participant(): void
    {
        [$initiator, $participant, $announcement] = $this->activityFixture();

        $this->actingAs($initiator)
            ->get(route('student_org.activities'))
            ->assertOk()
            ->assertSee('My Activities')
            ->assertSee($announcement->title);

        $this->actingAs($initiator)
            ->get(route('student_org.certificates.index', $announcement))
            ->assertOk()
            ->assertSee('Issue certificates')
            ->assertSee('Delivery method')
            ->assertSee($participant->name);

        $this->actingAs($initiator)
            ->post(route('student_org.certificates.issue', $announcement), [
                'certificates' => [$participant->id => UploadedFile::fake()->createWithContent('christian-certificate.pdf', "%PDF-1.4\nmanual certificate")],
            ])
            ->assertRedirect();

        $certificate = ActivityCertificate::query()->with('currentVersion')->firstOrFail();
        $this->assertSame($participant->id, $certificate->participant_id);
        $this->assertSame(1, $certificate->current_version);
        $this->assertNotNull($certificate->currentVersion);
        $this->assertStringStartsWith('PL-', $certificate->certificate_number);

        $this->actingAs($participant)
            ->get(route('participant.certificates'))
            ->assertOk()
            ->assertSee($announcement->title)
            ->assertSee($certificate->certificate_number);

        $this->actingAs($participant)
            ->get(route('participant.certificates.preview', $certificate))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_participant_correction_is_approved_and_reissued_as_a_new_version(): void
    {
        [$initiator, $participant, $announcement] = $this->activityFixture();
        $this->actingAs($initiator)->post(route('student_org.certificates.issue', $announcement), [
            'certificates' => [$participant->id => UploadedFile::fake()->createWithContent('christian-certificate.pdf', "%PDF-1.4\nmanual certificate")],
        ]);
        $certificate = ActivityCertificate::query()->firstOrFail();

        $this->actingAs($participant)
            ->post(route('participant.certificates.correction.store', $certificate), [
                'requested_name' => 'Corrected Participant Name',
                'reason' => 'name_spelling',
                'note' => 'Please correct the surname spelling.',
            ])
            ->assertRedirect();

        $correction = $certificate->correctionRequests()->firstOrFail();
        $this->actingAs($initiator)
            ->get(route('student_org.certificates.correction', $correction))
            ->assertOk()
            ->assertSee('Corrected Participant Name');

        $this->actingAs($initiator)
            ->post(route('student_org.certificates.correction.approve', $correction))
            ->assertSessionHasErrors('certificate');

        $this->actingAs($initiator)
            ->post(route('student_org.certificates.correction.approve', $correction), [
                'certificate' => UploadedFile::fake()->createWithContent('corrected-certificate.pdf', "%PDF-1.4\ncorrected manual certificate"),
            ])
            ->assertRedirect();

        $certificate->refresh();
        $this->assertSame(2, $certificate->current_version);
        $this->assertSame('Corrected Participant Name', $certificate->participant_name);
        $this->assertDatabaseHas('activity_certificate_correction_requests', ['id' => $correction->id, 'status' => 'approved']);
        $this->assertDatabaseHas('activity_certificate_versions', ['certificate_id' => $certificate->id, 'version' => 2, 'participant_name' => 'Corrected Participant Name']);
    }

    public function test_initiator_can_replace_and_resend_one_issued_certificate(): void
    {
        [$initiator, $participant, $announcement] = $this->activityFixture();
        $this->actingAs($initiator)->post(route('student_org.certificates.issue', $announcement), [
            'certificates' => [$participant->id => UploadedFile::fake()->createWithContent('wrong-certificate.pdf', "%PDF-1.4\nwrong certificate")],
        ]);
        $certificate = ActivityCertificate::query()->firstOrFail();

        $this->actingAs($initiator)
            ->post(route('student_org.certificates.replace', $announcement), [
                'replacement_mode' => 'individual',
                'replacement_certificates' => [$certificate->id => UploadedFile::fake()->createWithContent('corrected-certificate.pdf', "%PDF-1.4\ncorrected certificate")],
            ])
            ->assertRedirect();

        $certificate->refresh()->load('currentVersion');
        $this->assertSame(2, $certificate->current_version);
        $this->assertSame('corrected-certificate.pdf', $certificate->currentVersion->original_name);
        $this->assertDatabaseCount('activity_certificate_versions', 2);
        $this->assertDatabaseHas('audit_logs', ['action' => 'activity_certificate.replaced']);
    }

    public function test_initiator_can_send_one_shared_certificate_to_all_eligible_participants(): void
    {
        [$initiator, $participant, $announcement] = $this->activityFixture();
        $secondParticipant = $this->createUser(['role' => 'participant', 'participant_type' => 'student', 'program' => 'BSIT']);
        $announcement->applications()->create(['user_id' => $secondParticipant->id, 'status' => 'approved']);
        $session = AttendanceSession::query()->where('project_id', $announcement->project_id)->firstOrFail();
        AttendanceRecord::create([
            'session_id' => $session->id,
            'user_id' => $secondParticipant->id,
            'status' => 'valid',
            'attendance_source' => 'qr',
            'scanned_at' => now()->subDay(),
            'check_in_at' => now()->subDay(),
        ]);

        $this->actingAs($initiator)
            ->post(route('student_org.certificates.issue', $announcement), [
                'delivery_mode' => 'shared',
                'send_to_all' => '1',
                'shared_certificate' => UploadedFile::fake()->createWithContent('shared-certificate.png', 'shared certificate image'),
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('activity_certificates', 2);
        $this->assertDatabaseHas('activity_certificates', ['announcement_id' => $announcement->id, 'participant_id' => $participant->id]);
        $this->assertDatabaseHas('activity_certificates', ['announcement_id' => $announcement->id, 'participant_id' => $secondParticipant->id]);
        $this->assertSame(2, ActivityCertificate::query()->with('currentVersion')->get()->filter(fn (ActivityCertificate $certificate) => $certificate->currentVersion->original_name === 'shared-certificate.png')->count());

        $this->actingAs($initiator)
            ->post(route('student_org.certificates.replace', $announcement), [
                'replacement_mode' => 'shared',
                'replace_all' => '1',
                'replacement_certificate' => UploadedFile::fake()->createWithContent('corrected-shared-certificate.png', 'corrected shared certificate image'),
            ])
            ->assertRedirect();

        $this->assertSame(2, ActivityCertificate::query()->where('announcement_id', $announcement->id)->where('current_version', 2)->count());
    }

    public function test_draft_activity_cannot_be_completed_and_returns_an_inline_error(): void
    {
        [$initiator, , $announcement] = $this->activityFixture();
        $announcement->update(['status' => 'draft']);

        $this->actingAs($initiator)
            ->post(route('activities.completion.store', $announcement))
            ->assertRedirect()
            ->assertSessionHasErrors(['completion' => 'Publish the activity before marking it completed.']);
    }

    public function test_my_activities_tabs_filters_and_status_actions_are_scoped_correctly(): void
    {
        [$initiator, , $completed] = $this->activityFixture();
        $project = $completed->project()->firstOrFail();
        $draft = Announcement::create([
            'project_id' => $project->id,
            'created_by' => $initiator->id,
            'title' => 'Draft recruitment',
            'category' => 'Volunteer recruitment',
            'status' => 'draft',
            'slots_needed' => 4,
            'event_location' => 'Tagbilaran',
        ]);
        $published = Announcement::create([
            'project_id' => $project->id,
            'created_by' => $initiator->id,
            'title' => 'Published recruitment',
            'category' => 'Volunteer recruitment',
            'status' => 'published',
            'slots_needed' => 6,
            'event_date' => now()->addDay(),
            'event_location' => 'Panglao',
        ]);

        $this->actingAs($initiator)
            ->get(route('student_org.activities', ['tab' => 'all']))
            ->assertOk()
            ->assertSee($draft->title)
            ->assertSee($published->title)
            ->assertSee($completed->title)
            ->assertSee('Continue setup')
            ->assertSee('Open activity')
            ->assertSee('Manage certificates');

        $publishedPage = $this->actingAs($initiator)
            ->get(route('student_org.activities', ['tab' => 'published']));
        $publishedTableStart = strpos($publishedPage->getContent(), '<table class="ia-table">');
        $publishedTable = substr($publishedPage->getContent(), $publishedTableStart, strpos($publishedPage->getContent(), '</table>', $publishedTableStart) - $publishedTableStart);
        $publishedPage
            ->assertOk()
            ->assertSee($published->title)
            ;
        $this->assertStringNotContainsString($completed->title, $publishedTable);
        $this->assertStringNotContainsString($draft->title, $publishedTable);

        $completedPage = $this->actingAs($initiator)
            ->get(route('student_org.activities', ['tab' => 'completed']))
            ->assertOk()
            ->assertSee($completed->title);
        $completedTableStart = strpos($completedPage->getContent(), '<table class="ia-table">');
        $completedTable = substr($completedPage->getContent(), $completedTableStart, strpos($completedPage->getContent(), '</table>', $completedTableStart) - $completedTableStart);
        $this->assertStringNotContainsString($published->title, $completedTable);
        $this->assertStringNotContainsString($draft->title, $completedTable);

        $searchPage = $this->actingAs($initiator)
            ->get(route('student_org.activities', ['tab' => 'all', 'q' => 'Panglao']))
            ->assertOk()
            ->assertSee($published->title);
        $searchTableStart = strpos($searchPage->getContent(), '<table class="ia-table">');
        $searchTable = substr($searchPage->getContent(), $searchTableStart, strpos($searchPage->getContent(), '</table>', $searchTableStart) - $searchTableStart);
        $this->assertStringNotContainsString($draft->title, $searchTable);

        $this->actingAs($initiator)
            ->get(route('student_org.activities', ['tab' => 'published', 'date_filter' => 'today']))
            ->assertOk()
            ->assertSee('name="tab" value="published"', false)
            ->assertSee('value="today"', false);
    }

    public function test_existing_csa_cleared_projects_are_backfilled_into_my_activities_as_drafts(): void
    {
        $initiator = $this->createUser(['role' => 'student_org', 'organization_name' => 'Community Council']);
        $project = Project::create([
            'title' => 'CSA-cleared activity without recruitment',
            'description' => 'Ready for future volunteer recruitment.',
            'created_by' => $initiator->id,
            'status' => 'csa_cleared',
        ]);

        $migration = require base_path('database/migrations/2026_12_16_000001_create_draft_recruitment_for_csa_cleared_projects.php');
        $migration->up();
        $migration->up();

        $this->assertDatabaseCount('announcements', 1);
        $activity = Announcement::where('project_id', $project->id)->where('category', 'Volunteer recruitment')->firstOrFail();
        $this->assertSame('draft', $activity->status);

        $this->actingAs($initiator)
            ->get(route('student_org.activities', ['tab' => 'all']))
            ->assertOk()
            ->assertSee($project->title)
            ->assertSee('Draft')
            ->assertSee('CSA cleared · Ready for announcement')
            ->assertSee('Continue setup');
    }

    private function activityFixture(): array
    {
        $initiator = $this->createUser(['role' => 'student_org', 'organization_name' => 'Community Council']);
        $participant = $this->createUser(['role' => 'participant', 'participant_type' => 'student', 'program' => 'BSIT']);
        $project = Project::create([
            'title' => 'Community Literacy Workshop',
            'description' => 'A completed activity.',
            'created_by' => $initiator->id,
            'status' => 'csa_cleared',
        ]);
        $announcement = Announcement::create([
            'project_id' => $project->id,
            'created_by' => $initiator->id,
            'title' => 'Community Literacy Workshop',
            'description' => 'Activity description.',
            'category' => 'Volunteer recruitment',
            'status' => 'published',
            'slots_needed' => 10,
            'event_date' => now()->subDay(),
            'completed_at' => now(),
            'completed_by' => $initiator->id,
        ]);
        $announcement->applications()->create(['user_id' => $participant->id, 'status' => 'approved']);
        $session = AttendanceSession::create([
            'project_id' => $project->id,
            'qr_token' => Str::random(40),
            'latitude' => 9.65,
            'longitude' => 123.85,
            'radius_meters' => 20,
            'opens_at' => now()->subDay(),
            'closes_at' => now()->addDay(),
            'status' => 'closed',
        ]);
        AttendanceRecord::create([
            'session_id' => $session->id,
            'user_id' => $participant->id,
            'status' => 'valid',
            'attendance_source' => 'qr',
            'scanned_at' => now()->subDay(),
            'check_in_at' => now()->subDay(),
        ]);

        return [$initiator, $participant, $announcement];
    }

    private function createUser(array $attributes = []): User
    {
        return User::factory()->create([
            'username' => 'certificate-'.Str::lower(Str::random(12)),
            ...$attributes,
        ]);
    }
}
