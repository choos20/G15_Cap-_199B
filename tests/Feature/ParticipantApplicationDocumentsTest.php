<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Project;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Models\VolunteerApplicationAttachment;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DocumentFixtures;
use Tests\TestCase;

class ParticipantApplicationDocumentsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        Notification::fake();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('role')->default('participant');
            $table->boolean('must_change_password')->default(false);
            $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        Schema::create('projects', function (Blueprint $table) {
            $table->softDeletes('archived_at');
            $table->id();
            $table->string('title');
            $table->unsignedBigInteger('created_by');
            $table->string('status');
            $table->timestamps();
        });
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('created_by');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category')->default('General');
            $table->string('status')->default('draft');
            $table->unsignedInteger('slots_needed')->nullable();
            $table->dateTime('application_deadline')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamp('event_date')->nullable();
            $table->string('event_location')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
        });
        Schema::create('announcement_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('announcement_id');
            $table->string('original_name');
            $table->string('file_path');
            $table->timestamps();
        });
        Schema::create('volunteer_applications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('announcement_id');
            $table->unsignedBigInteger('user_id');
            $table->string('status')->default('pending');
            $table->text('decision_notes')->nullable();
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamps();
        });
        Schema::create('volunteer_application_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('volunteer_application_id');
            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->binary('file_data')->nullable();
            $table->string('file_mime')->nullable();
            $table->string('file_sha256', 64)->nullable();
            $table->string('file_disk', 20)->nullable();
            $table->timestamps();
        });
        Schema::create('saved_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('announcement_id');
            $table->timestamps();
            $table->unique(['user_id', 'announcement_id']);
        });
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id')->nullable();
        });
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('session_id');
            $table->unsignedBigInteger('user_id');
            $table->string('status')->nullable();
            $table->string('attendance_source')->nullable();
            $table->string('check_in_status')->nullable();
            $table->dateTime('check_in_at')->nullable();
            $table->dateTime('scanned_at')->nullable();
        });
    }

    public function test_applications_accept_at_most_five_supporting_documents(): void
    {
        $organizer = User::factory()->create(['role' => 'student_org']);
        $participant = User::factory()->create([
            'role' => 'participant',
            'must_change_password' => false,
        ]);
        $project = Project::create([
            'title' => 'Community Activity',
            'created_by' => $organizer->id,
            'status' => 'csa_cleared',
        ]);
        $announcement = Announcement::create([
            'project_id' => $project->id,
            'created_by' => $organizer->id,
            'title' => 'Volunteer Opportunity',
            'category' => 'Volunteer recruitment',
            'status' => 'published',
            'slots_needed' => 10,
            'event_date' => now()->addWeek(),
        ]);

        $this->actingAs($participant)
            ->get(route('participant.activities.show', $announcement))
            ->assertOk()
            ->assertSee('Upload 1–5 files')
            ->assertSee('application-documents-list')
            ->assertSee('View')
            ->assertSee('Remove');

        $this->post(route('participant.activities.apply', $announcement), [
            'documents' => [
                UploadedFile::fake()->createWithContent('one.pdf', '%PDF-1.4 one'),
                UploadedFile::fake()->createWithContent('two.pdf', '%PDF-1.4 two'),
                UploadedFile::fake()->createWithContent('three.pdf', '%PDF-1.4 three'),
                UploadedFile::fake()->createWithContent('four.pdf', '%PDF-1.4 four'),
                UploadedFile::fake()->createWithContent('five.pdf', '%PDF-1.4 five'),
                UploadedFile::fake()->create('six.pdf', 10, 'application/pdf'),
            ],
        ])->assertSessionHasErrors('documents');

        $this->assertDatabaseCount('volunteer_applications', 0);

        $this->post(route('participant.activities.apply', $announcement), [
            'documents' => [
                UploadedFile::fake()->createWithContent('one.pdf', '%PDF-1.4 one'),
                UploadedFile::fake()->createWithContent('two.pdf', '%PDF-1.4 two'),
                UploadedFile::fake()->createWithContent('three.pdf', '%PDF-1.4 three'),
                UploadedFile::fake()->createWithContent('four.pdf', '%PDF-1.4 four'),
                UploadedFile::fake()->createWithContent('five.pdf', '%PDF-1.4 five'),
            ],
        ])->assertRedirect(route('participant.activities.show', $announcement));

        $this->assertDatabaseCount('volunteer_applications', 1);
        $this->assertDatabaseCount('volunteer_application_attachments', 5);
        $this->assertCount(5, Storage::disk('local')->allFiles('volunteer_documents'));

        $application = VolunteerApplication::firstOrFail();
        $this->get(route('participant.applications'))
            ->assertOk()
            ->assertSee('one.pdf')
            ->assertSee('two.pdf')
            ->assertSee('three.pdf')
            ->assertSee('four.pdf')
            ->assertSee('five.pdf')
            ->assertDontSee('>View</a>', false)
            ->assertDontSee('>Remove</button>', false);

        $this->assertTrue(Route::has('volunteer_applications.documents.view'));
        $this->assertFalse(Route::has('participant.applications.documents.remove'));
        $this->assertDatabaseCount('volunteer_application_attachments', 5);
        $this->assertCount(5, Storage::disk('local')->allFiles('volunteer_documents'));
    }

    public static function previewableDocuments(): array
    {
        return [
            'PDF' => ['pdf', 'pdf', 'application/pdf'],
            'Word' => ['docx', 'docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'Excel XLS' => ['xls', 'spreadsheet', 'application/vnd.ms-excel'],
            'Excel XLSX' => ['xlsx', 'spreadsheet', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        ];
    }

    #[DataProvider('previewableDocuments')]
    public function test_applicant_and_organizer_can_preview_and_download_submitted_documents(string $extension, string $kind, string $mime): void
    {
        [$organizer, $participant, $announcement] = $this->createOpportunity();
        $bytes = DocumentFixtures::{$extension}();
        $this->actingAs($participant)->post(route('participant.activities.apply', $announcement), [
            'documents' => [UploadedFile::fake()->createWithContent("supporting-document.{$extension}", $bytes)],
        ])->assertSessionHasNoErrors()->assertRedirect(route('participant.activities.show', $announcement));

        $attachment = VolunteerApplicationAttachment::firstOrFail();
        $this->assertSame($bytes, Storage::disk('local')->get($attachment->file_path));
        $this->assertSame($bytes, $attachment->fresh()->file_data);
        $this->assertSame(hash('sha256', $bytes), $attachment->fresh()->file_sha256);
        $this->assertSame('local', $attachment->fresh()->file_disk);
        Storage::disk('local')->delete($attachment->file_path);
        Storage::disk('public')->assertMissing($attachment->file_path);

        foreach ([$participant, $organizer] as $user) {
            $backUrl = $user->is($organizer)
                ? route('student_org.volunteers.show', $announcement)
                : route('participant.applications');
            $this->actingAs($user)->get(route('volunteer_applications.documents.view', $attachment))
                ->assertOk()->assertViewIs('volunteer_applications.document_preview')
                ->assertSee('data-preview-kind="'.$kind.'"', false)
                ->assertSee($attachment->original_name)->assertSee($participant->name)
                ->assertSee($backUrl)->assertSee('Download original file');
            $this->get(route('volunteer_applications.documents.content', $attachment))
                ->assertOk()->assertHeader('Content-Type', $mime)
                ->assertHeader('Content-Length', (string) strlen($bytes))
                ->assertHeader('X-Document-SHA256', hash('sha256', $bytes))
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Content-Disposition', 'inline; filename='.$attachment->original_name)
                ->assertHeaderContains('Cache-Control', 'no-store')
                ->assertContent($bytes);
            $this->get(route('volunteer_applications.documents.download', $attachment))
                ->assertOk()->assertDownload($attachment->original_name)
                ->assertHeaderContains('Cache-Control', 'no-store')
                ->assertStreamedContent($bytes);
        }
    }

    public static function unrelatedUsers(): array
    {
        return [
            'another participant' => ['participant'],
            'another organization' => ['student_org'],
            'another department' => ['college_department'],
            'a project reviewer' => ['celp_head'],
        ];
    }

    #[DataProvider('unrelatedUsers')]
    public function test_other_users_cannot_view_or_download_supporting_documents(string $role): void
    {
        [, $participant, $announcement] = $this->createOpportunity();
        $attachment = $this->storeDocument($participant, $announcement, 'private.pdf', DocumentFixtures::pdf());
        $otherUser = User::factory()->create(['role' => $role, 'must_change_password' => false]);
        foreach (['view', 'content', 'download'] as $action) {
            $this->actingAs($otherUser)->get(route('volunteer_applications.documents.'.$action, $attachment))->assertForbidden();
        }
    }

    public function test_document_routes_require_sign_in(): void
    {
        [, $participant, $announcement] = $this->createOpportunity();
        $attachment = $this->storeDocument($participant, $announcement, 'private.pdf', DocumentFixtures::pdf());
        foreach (['view', 'content', 'download'] as $action) {
            $this->get(route('volunteer_applications.documents.'.$action, $attachment))->assertRedirect(route('login'));
        }
    }

    public static function organizerRoles(): array
    {
        return ['student organization' => ['student_org'], 'college department' => ['college_department']];
    }

    #[DataProvider('organizerRoles')]
    public function test_review_applicants_has_explicit_document_actions_for_each_organizer_role(string $role): void
    {
        [$organizer, $participant, $announcement] = $this->createOpportunity($role);
        $pdf = $this->storeDocument($participant, $announcement, 'Parental consent.pdf', DocumentFixtures::pdf());
        $xlsx = $this->storeDocument($participant, $announcement, 'Volunteer schedule.xlsx', DocumentFixtures::xlsx());
        $doc = $this->storeDocument($participant, $announcement, 'Legacy consent.doc', 'Original Word document');

        $this->actingAs($organizer)->get(route('student_org.volunteers.show', $announcement))
            ->assertOk()->assertSee('volunteer-documents.css')
            ->assertSee('View Parental consent.pdf (opens in a new tab)')
            ->assertSee('Download Parental consent.pdf')
            ->assertSee('target="_blank" rel="noopener noreferrer"', false)
            ->assertSee(route('volunteer_applications.documents.view', $pdf))
            ->assertSee(route('volunteer_applications.documents.view', $xlsx))
            ->assertSee(route('volunteer_applications.documents.download', $doc))
            ->assertDontSee(route('volunteer_applications.documents.view', $doc))
            ->assertSee('Download to open')->assertSee('KB');
        $this->get(route('volunteer_applications.documents.content', $xlsx))->assertOk();
    }

    public function test_excel_uploads_still_enforce_file_size_and_type_limits(): void
    {
        [, $participant, $announcement] = $this->createOpportunity();
        $this->actingAs($participant)->get(route('participant.activities.show', $announcement))
            ->assertOk()->assertSee('accept=".pdf,.doc,.docx,.xls,.xlsx"', false)->assertSee('files up to 5 MB each.');

        foreach ([
            UploadedFile::fake()->create('oversized.xlsx', 5121, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
            UploadedFile::fake()->createWithContent('unsupported.txt', 'Not a supporting document'),
        ] as $file) {
            $this->post(route('participant.activities.apply', $announcement), ['documents' => [$file]])
                ->assertSessionHasErrors('documents.0');
        }
        $this->assertDatabaseCount('volunteer_applications', 0);
        $this->assertDatabaseCount('volunteer_application_attachments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('volunteer_documents'));
    }

    public function test_legacy_word_documents_remain_downloadable_with_a_preview_fallback(): void
    {
        [$organizer, $participant, $announcement] = $this->createOpportunity();
        $bytes = 'Existing legacy Word document';
        $attachment = $this->storeDocument($participant, $announcement, 'consent.doc', $bytes);
        $this->actingAs($organizer)->get(route('volunteer_applications.documents.view', $attachment))
            ->assertOk()->assertSee('data-preview-kind="unsupported"', false)->assertSee('Download original file');
        $this->getJson(route('volunteer_applications.documents.content', $attachment))
            ->assertStatus(415)->assertHeader('X-Document-Error', 'unsupported');
        $this->get(route('volunteer_applications.documents.download', $attachment))
            ->assertDownload('consent.doc')->assertStreamedContent($bytes);
    }

    public function test_missing_private_documents_are_not_served_from_the_public_disk(): void
    {
        [$organizer, $participant, $announcement] = $this->createOpportunity();
        $attachment = $this->storeDocument($participant, $announcement, 'consent.pdf', DocumentFixtures::pdf());
        Storage::disk('local')->delete($attachment->file_path);
        Storage::disk('public')->put($attachment->file_path, DocumentFixtures::pdf());

        $this->actingAs($organizer)->get(route('volunteer_applications.documents.view', $attachment))
            ->assertOk()->assertSee('data-preview-error')->assertSee('Download original file');
        $this->getJson(route('volunteer_applications.documents.content', $attachment))
            ->assertNotFound()->assertHeader('X-Document-Error', 'missing');
        $this->get(route('volunteer_applications.documents.download', $attachment))->assertNotFound();
    }

    public function test_damaged_excel_documents_show_an_error_without_changing_the_original(): void
    {
        [$organizer, $participant, $announcement] = $this->createOpportunity();
        $attachment = $this->storeDocument($participant, $announcement, 'budget.xlsx', DocumentFixtures::xlsx());
        Storage::disk('local')->put($attachment->file_path, 'Truncated upload');
        $this->actingAs($organizer)->getJson(route('volunteer_applications.documents.content', $attachment))
            ->assertStatus(422)->assertHeader('X-Document-Error', 'size_mismatch');

        $attachment->update(['size' => strlen('Truncated upload')]);
        $this->getJson(route('volunteer_applications.documents.content', $attachment))
            ->assertStatus(422)->assertHeader('X-Document-Error', 'corrupt');
        $this->assertSame('Truncated upload', Storage::disk('local')->get($attachment->file_path));
    }

    protected function createOpportunity(string $organizerRole = 'student_org'): array
    {
        $organizer = User::factory()->create(['role' => $organizerRole, 'must_change_password' => false]);
        $participant = User::factory()->create(['role' => 'participant', 'must_change_password' => false]);
        $project = Project::create(['title' => 'Community Activity', 'created_by' => $organizer->id, 'status' => 'csa_cleared']);
        $announcement = Announcement::create([
            'project_id' => $project->id, 'created_by' => $organizer->id, 'title' => 'Volunteer Opportunity',
            'category' => 'Volunteer recruitment', 'status' => 'published', 'slots_needed' => 10,
            'event_date' => now()->addWeek(),
        ]);

        return [$organizer, $participant, $announcement];
    }

    protected function storeDocument(User $participant, Announcement $announcement, string $name, string $bytes): VolunteerApplicationAttachment
    {
        $application = VolunteerApplication::firstOrCreate([
            'announcement_id' => $announcement->id, 'user_id' => $participant->id,
        ], ['status' => 'pending']);
        $path = 'volunteer_documents/'.uniqid().'-'.$name;
        Storage::disk('local')->put($path, $bytes);

        return $application->attachments()->create([
            'original_name' => $name, 'file_path' => $path, 'size' => strlen($bytes),
        ]);
    }
}
