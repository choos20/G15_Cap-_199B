<?php

namespace Tests\Feature;

use App\Models\Template;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DocumentFixtures;
use Tests\TestCase;

class TemplateManagementAuthorizationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('role')->default('participant');
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table): void {
            $table->softDeletes('archived_at');
            $table->id();
            $table->foreignId('created_by')->nullable();
            $table->string('title')->default('');
            $table->text('description')->nullable();
            $table->string('status')->default('submitted');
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

        Schema::create('templates', function (Blueprint $table) {
            $table->id();
            $table->string('original_name');
            $table->string('file_path');
            $table->binary('file_data')->nullable();
            $table->string('file_mime')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('file_sha256', 64)->nullable();
            $table->string('file_disk', 20)->nullable();
            $table->foreignId('uploaded_by');
            $table->string('source')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_02_000001_add_template_archives_and_history.php'))->up();
    }

    public static function spreadsheetFormats(): array
    {
        return [
            'Excel 97-2003' => ['xls', 'application/vnd.ms-excel'],
            'Excel workbook' => ['xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            'Uppercase extension' => ['XLSX', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        ];
    }

    public function test_forms_are_sorted_before_pagination_and_filters_are_preserved(): void
    {
        $uploader = User::factory()->create(['name' => 'Test uploader']);
        foreach (range(1, 21) as $number) {
            Template::create(['original_name' => sprintf('Form %02d.pdf', $number), 'file_path' => 'forms/'.$number, 'uploaded_by' => $uploader->id, 'source' => 'celp']);
        }
        Template::create(['original_name' => 'Other.pdf', 'file_path' => 'forms/other', 'uploaded_by' => $uploader->id, 'source' => 'csa']);
        $response = $this->actingAs(User::factory()->create(['role' => 'participant']))
            ->get(route('templates.index', ['q' => 'Test uploader', 'source' => 'celp', 'sort' => 'name_desc']))
            ->assertOk()->assertSeeInOrder(['Form 21.pdf', 'Form 20.pdf'])->assertDontSee('Other.pdf');
        $this->assertSame(21, $response->viewData('templates')->total());
        $this->assertSame('Form 12.pdf', $response->viewData('templates')->last()->original_name);
        $this->assertStringContainsString('sort=name_desc', $response->viewData('templates')->url(2));
    }

    #[DataProvider('spreadsheetFormats')]
    public function test_excel_templates_can_be_uploaded_previewed_and_downloaded(string $extension, string $mime): void
    {
        $officer = User::factory()->create(['role' => 'coordinator']);
        $bytes = strtolower($extension) === 'xls' ? DocumentFixtures::xls() : DocumentFixtures::xlsx();
        $name = 'activity-budget.'.$extension;
        $this->actingAs($officer)->post(route('templates.store'), [
            'template' => $this->templateUpload($name, $bytes),
        ])->assertRedirect(route('templates.manage'))->assertSessionHasNoErrors();

        $template = Template::sole();
        $this->assertSame($name, $template->original_name);
        $this->assertSame($mime, $template->file_mime);
        $this->assertSame($bytes, $template->file_data);
        $this->assertSame(strlen($bytes), $template->file_size);
        $this->assertSame(hash('sha256', $bytes), $template->file_sha256);
        $this->assertSame($bytes, Storage::disk('local')->get($template->file_path));
        $this->get(route('templates.manage'))->assertOk()
            ->assertSee('accept=".pdf,.doc,.docx,.xls,.xlsx"', false)
            ->assertSeeInOrder(['1</div><div class="tpl-summary-label">Excel spreadsheets'], false)
            ->assertSeeInOrder(['0</div><div class="tpl-summary-label">Word documents'], false);

        $this->actingAs(User::factory()->create(['role' => 'participant']));
        $this->get(route('templates.index'))->assertOk()->assertSee($name)->assertSee('Excel spreadsheet');
        $this->get(route('templates.preview', $template))->assertOk()->assertSee('data-preview-kind="spreadsheet"', false);
        $this->get(route('templates.preview.content', $template))->assertOk()->assertHeader('Content-Type', $mime)->assertContent($bytes);
        $this->get(route('templates.download', $template))->assertOk()->assertHeader('Content-Type', $mime)->assertContent($bytes);
    }

    public function test_excel_replacements_preserve_preview_and_download_of_each_previous_version(): void
    {
        $officer = User::factory()->create(['role' => 'celp_secretary']);
        $this->actingAs($officer)->post(route('templates.store'), [
            'template' => $this->templateUpload('original.pdf', DocumentFixtures::pdf()),
        ])->assertSessionHasNoErrors();
        $template = Template::sole();
        $files = [
            ['budget.xls', DocumentFixtures::xls(), 'application/vnd.ms-excel'],
            ['budget.xlsx', DocumentFixtures::xlsx(), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            ['revised.pdf', DocumentFixtures::pdf(), 'application/pdf'],
        ];

        foreach ($files as $index => [$name, $bytes, $mime]) {
            $previous = $template->fresh();
            $this->post(route('templates.replace', $template), [
                'template' => $this->templateUpload($name, $bytes),
                'current_version' => $previous->current_version,
            ])->assertRedirect(route('templates.manage'))->assertSessionHasNoErrors();
            $template->refresh();
            $this->assertSame($index + 2, $template->current_version);
            $this->assertSame($officer->id, $template->uploaded_by);
            $version = $template->versions()->where('version_number', $previous->current_version)->sole();
            $this->assertSame($previous->original_name, $version->original_name);
            $this->assertSame($previous->file_data, $version->file_data);
            $this->get(route('templates.download', $template))->assertOk()->assertHeader('Content-Type', $mime)->assertContent($bytes);
            $this->get(route('templates.versions.preview', [$template, $version]))->assertOk();
            $this->get(route('templates.versions.content', [$template, $version]))->assertOk()
                ->assertHeader('Content-Type', $previous->file_mime)->assertContent($previous->file_data);
            $this->get(route('templates.versions.download', [$template, $version]))->assertOk()->assertContent($previous->file_data);
        }

        $this->get(route('templates.history', $template))->assertOk()->assertSee('budget.xls')->assertSee('budget.xlsx');
    }

    public function test_invalid_or_oversized_excel_files_are_rejected_without_changing_templates_or_history(): void
    {
        $officer = User::factory()->create(['role' => 'coordinator']);
        $original = DocumentFixtures::pdf();
        $this->actingAs($officer)->post(route('templates.store'), [
            'template' => $this->templateUpload('original.pdf', $original),
        ])->assertSessionHasNoErrors();
        $template = Template::sole();
        $storedFiles = Storage::disk('local')->allFiles();

        $invalidFiles = [
            $this->templateUpload('renamed.xls', 'This is plain text, not a workbook.'),
            $this->templateUpload('renamed.xlsx', 'This is plain text, not a workbook.'),
            $this->templateUpload('word-document.xlsx', DocumentFixtures::docx()),
            $this->templateUpload('workbook.exe', DocumentFixtures::xlsx()),
            UploadedFile::fake()->createWithContent('oversized.xlsx', DocumentFixtures::xlsx())->size(10241),
        ];
        foreach ($invalidFiles as $file) {
            foreach ([route('templates.store'), route('templates.replace', $template)] as $url) {
                $this->from(route('templates.manage'))->post($url, ['template' => $file])->assertRedirect(route('templates.manage'));
                $this->assertTrue(session('errors')?->has('template') ?? false, 'Unexpectedly accepted '.$file->getClientOriginalName().' at '.$url);
                $this->assertDatabaseCount('templates', 1);
                $this->assertDatabaseCount('template_versions', 0);
                $this->assertDatabaseCount('template_events', 0);
                $this->assertSame($original, $template->fresh()->file_data);
                $this->assertSame(1, $template->fresh()->current_version);
                $this->assertSame($storedFiles, Storage::disk('local')->allFiles());
            }
        }
    }

    public function test_celp_staff_can_replace_the_heads_templates_and_preserve_the_original_file_and_uploader(): void
    {
        $head = User::factory()->create(['role' => 'celp_head']);
        foreach (Template::CELP_ROLES as $role) {
            $actor = User::factory()->create(['role' => $role]);
            $template = $this->templateUploadedBy($head);
            $original = DocumentFixtures::pdf();
            Storage::disk('public')->put($template->file_path, $original);
            $this->actingAs($actor)->get(route('templates.manage'))->assertOk()
                ->assertSee('action="'.route('templates.replace', $template).'"', false)
                ->assertSee('data-archive-url="'.route('templates.archive', $template).'"', false);
            $updated = DocumentFixtures::docx();
            $this->post(route('templates.replace', $template), [
                'template' => UploadedFile::fake()->createWithContent('updated-requirements.docx', $updated),
                'current_version' => 1,
            ])->assertRedirect(route('templates.manage'))->assertSessionHasNoErrors();
            $template->refresh();
            $this->assertSame($head->id, $template->uploaded_by);
            $this->assertSame('celp', $template->source);
            $this->assertSame(2, $template->current_version);
            $this->assertSame($actor->id, $template->last_replaced_by);
            $version = $template->versions()->sole();
            $this->assertSame($original, $version->file_data);
            $this->assertSame($original, Storage::disk('local')->get($version->file_path));
            Storage::disk('public')->assertMissing('templates/requirements-'.$head->id.'.pdf');
            $this->get(route('templates.download', $template))->assertOk()->assertContent($updated);
            $this->get(route('templates.versions.download', [$template, $version]))->assertOk()->assertContent($original);
            $this->get(route('templates.versions.preview', [$template, $version]))->assertOk()->assertSee('Version:');
            $this->get(route('templates.versions.content', [$template, $version]))->assertOk()->assertContent($original);
            $this->get(route('templates.history', $template))->assertOk()->assertSee($actor->name)->assertSee($head->name)->assertSee('Version 1');
            $this->assertDatabaseHas('template_events', ['template_id' => $template->id, 'actor_id' => $actor->id, 'action' => 'replaced', 'version_number' => 2]);
        }
    }

    public function test_csa_templates_keep_the_existing_owner_and_head_permissions(): void
    {
        $csaDirector = User::factory()->create(['role' => 'csa_director']);
        $secretary = User::factory()->create(['role' => 'celp_secretary']);
        $celpTemplate = $this->templateUploadedBy($secretary);
        $csaTemplate = $this->templateUploadedBy($csaDirector);
        foreach (['celp_secretary', 'coordinator'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->post(route('templates.replace', $csaTemplate))->assertForbidden();
            $this->post(route('templates.archive', $csaTemplate))->assertForbidden();
            $this->post(route('templates.restore', $csaTemplate))->assertForbidden();
            $this->get(route('templates.history', $csaTemplate))->assertForbidden();
        }
        $this->actingAs($csaDirector)->get(route('templates.manage'))->assertOk()
            ->assertDontSee('data-archive-url="'.route('templates.archive', $celpTemplate).'"', false)
            ->assertSee('data-archive-url="'.route('templates.archive', $csaTemplate).'"', false);
        $this->post(route('templates.replace', $celpTemplate))->assertForbidden();
        $this->post(route('templates.archive', $celpTemplate))->assertForbidden();
        $head = User::factory()->create(['role' => 'celp_head']);
        $this->actingAs($head)->get(route('templates.manage'))->assertOk()
            ->assertSee('data-archive-url="'.route('templates.archive', $csaTemplate).'"', false);
        $this->post(route('templates.archive', $csaTemplate), ['archive_reason' => 'Superseded form'])->assertRedirect();
        $this->assertSoftDeleted('templates', ['id' => $csaTemplate->id], deletedAtColumn: 'archived_at');
    }

    public function test_archive_requires_a_reason_preserves_legacy_files_and_can_be_restored_by_another_celp_officer(): void
    {
        $head = User::factory()->create(['role' => 'celp_head']);
        $secretary = User::factory()->create(['role' => 'celp_secretary']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $template = $this->templateUploadedBy($head);
        $bytes = DocumentFixtures::pdf();
        Storage::disk('public')->put($template->file_path, $bytes);
        $this->actingAs($secretary);
        $this->post(route('templates.archive', $template))->assertSessionHasErrors('archive_reason');
        $this->post(route('templates.archive', $template), ['archive_reason' => '   '])->assertSessionHasErrors('archive_reason');
        $this->assertDatabaseHas('templates', ['id' => $template->id, 'archived_at' => null]);
        $this->post(route('templates.archive', $template), ['archive_reason' => 'Replaced by an updated office form'])->assertRedirect();
        $this->assertSoftDeleted('templates', ['id' => $template->id], deletedAtColumn: 'archived_at');
        $archived = Template::withTrashed()->findOrFail($template->id);
        $this->assertSame($bytes, $archived->file_data);
        Storage::disk('public')->assertMissing($template->file_path);
        $this->assertSame($bytes, Storage::disk('local')->get($template->file_path));
        $this->get(route('templates.manage'))->assertOk()->assertDontSee($template->original_name);
        $this->get(route('templates.manage', ['archived' => 1]))->assertOk()->assertSee($template->original_name)->assertSee('Replaced by an updated office form')->assertSee('Restore');
        $this->get(route('templates.download', $template))->assertOk()->assertContent($bytes);
        $this->post(route('templates.replace', $template), ['template' => UploadedFile::fake()->createWithContent('another.docx', DocumentFixtures::docx())])->assertStatus(409);
        $this->actingAs($coordinator)->post(route('templates.restore', $template))->assertRedirect();
        $this->assertDatabaseHas('templates', ['id' => $template->id, 'archived_at' => null, 'uploaded_by' => $head->id]);
        $this->get(route('templates.history', $template))->assertOk()->assertSee($secretary->name)->assertSee($coordinator->name)->assertSee('Replaced by an updated office form');
        $this->assertSame(['archived', 'restored'], $template->events()->reorder('id')->pluck('action')->all());
    }

    public function test_archived_files_are_hidden_from_ordinary_lists_counts_and_all_direct_document_endpoints(): void
    {
        $head = User::factory()->create(['role' => 'celp_head']);
        $template = $this->templateUploadedBy($head);
        $template->update(['file_data' => DocumentFixtures::pdf()]);
        $this->actingAs($head)->post(route('templates.archive', $template), ['archive_reason' => 'No longer current'])->assertRedirect();
        foreach (['participant', 'external_participant', 'student_org', 'college_department', 'csa_director'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach (['templates.preview', 'templates.preview.content', 'templates.download'] as $route) {
                $this->get(route($route, $template))->assertNotFound();
            }
            $this->followingRedirects()->get(route('templates.index'))->assertOk()->assertDontSee($template->original_name);
        }
        $this->assertSame(0, Template::count());
        $this->assertSame(1, Template::withTrashed()->count());
    }

    public function test_non_managers_cannot_manage_templates_even_when_they_are_the_recorded_uploader(): void
    {
        foreach (['participant', 'external_participant', 'student_org', 'college_department'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $template = $this->templateUploadedBy($user);
            $this->actingAs($user);
            foreach (['templates.replace', 'templates.archive', 'templates.restore'] as $route) {
                $this->post(route($route, $template))->assertForbidden();
            }
            $this->get(route('templates.history', $template))->assertForbidden();
        }
    }

    public function test_version_history_survives_multiple_replacements_and_rejects_cross_template_access(): void
    {
        $head = User::factory()->create(['role' => 'celp_head']);
        $actor = User::factory()->create(['role' => 'celp_secretary']);
        $template = $this->templateUploadedBy($head);
        $original = DocumentFixtures::pdf();
        $template->update(['file_data' => $original]);
        $second = DocumentFixtures::docx();
        $this->actingAs($actor)->post(route('templates.replace', $template), ['template' => UploadedFile::fake()->createWithContent('second.docx', $second)])->assertRedirect();
        $this->post(route('templates.replace', $template), ['template' => UploadedFile::fake()->createWithContent('third.pdf', $original), 'current_version' => 2])->assertRedirect();
        $versions = $template->versions()->get();
        $this->assertSame(3, $template->fresh()->current_version);
        $this->assertSame([2, 1], $versions->pluck('version_number')->all());
        $this->assertSame($second, $versions[0]->file_data);
        $this->assertSame($actor->name, $versions[0]->uploader_name);
        $this->assertSame($original, $versions[1]->file_data);
        $other = $this->templateUploadedBy($head);
        foreach (['templates.versions.preview', 'templates.versions.content', 'templates.versions.download'] as $route) {
            $this->get(route($route, [$other, $versions[0]]))->assertNotFound();
        }
        foreach (['participant', 'student_org', 'csa_director'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach (['templates.versions.preview', 'templates.versions.content', 'templates.versions.download'] as $route) {
                $this->get(route($route, [$template, $versions[0]]))->assertForbidden();
            }
        }
    }

    public function test_stale_and_identical_replacements_do_not_create_history_or_change_the_current_file(): void
    {
        $actor = User::factory()->create(['role' => 'coordinator']);
        $template = $this->templateUploadedBy($actor);
        $bytes = DocumentFixtures::pdf();
        $template->update(['file_data' => $bytes]);
        $this->actingAs($actor);
        foreach (['current_version' => 99, 'same_version' => 1] as $version) {
            $this->post(route('templates.replace', $template), ['template' => UploadedFile::fake()->createWithContent('same.pdf', $bytes), 'current_version' => $version])->assertSessionHasErrors('template');
        }
        $this->assertDatabaseCount('template_versions', 0);
        $this->assertDatabaseCount('template_events', 0);
        $this->assertSame($bytes, $template->fresh()->file_data);
    }

    public function test_history_storage_failure_leaves_the_current_document_and_records_unchanged(): void
    {
        $actor = User::factory()->create(['role' => 'celp_secretary']);
        $template = $this->templateUploadedBy($actor);
        $bytes = DocumentFixtures::pdf();
        $template->update(['file_data' => $bytes]);
        Storage::shouldReceive('disk')->with('local')->andReturnSelf();
        Storage::shouldReceive('put')->once()->andReturn(false);
        Storage::shouldReceive('exists')->andReturn(false);
        $this->actingAs($actor)->postJson(route('templates.replace', $template), ['template' => UploadedFile::fake()->createWithContent('new.docx', DocumentFixtures::docx())])->assertStatus(503);
        $this->assertDatabaseCount('template_versions', 0);
        $this->assertDatabaseCount('template_events', 0);
        $this->assertSame($bytes, $template->fresh()->file_data);
        $this->assertSame(1, $template->fresh()->current_version);
    }

    public function test_archive_and_restore_are_idempotent_and_the_old_delete_endpoint_is_unavailable(): void
    {
        $actor = User::factory()->create(['role' => 'celp_head']);
        $template = $this->templateUploadedBy($actor);
        $this->actingAs($actor);
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->post(route('templates.archive', $template), ['archive_reason' => 'Retained for office records'])->assertRedirect();
        }
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->post(route('templates.restore', $template))->assertRedirect();
        }
        $this->assertDatabaseCount('template_events', 2);
        $this->delete('/templates/'.$template->id)->assertNotFound();
        $this->assertDatabaseHas('templates', ['id' => $template->id]);
    }

    public function test_document_audit_includes_archived_templates(): void
    {
        $actor = User::factory()->create(['role' => 'celp_head']);
        $template = $this->templateUploadedBy($actor);
        $template->update(['file_data' => DocumentFixtures::pdf()]);
        $this->actingAs($actor)->post(route('templates.archive', $template), ['archive_reason' => 'Retained form'])->assertRedirect();
        $this->artisan('documents:audit', ['--type' => 'template', '--id' => [$template->id]])->assertSuccessful();
    }

    public function test_preview_and_download_share_authenticated_read_access(): void
    {
        Storage::fake('public');

        $participant = User::factory()->create(['role' => 'participant']);
        $template = Template::create([
            'original_name' => 'celp-requirements.docx',
            'file_path' => 'templates/celp-requirements.docx',
            'uploaded_by' => $participant->id,
            'source' => 'celp',
        ]);
        Storage::disk('public')->put($template->file_path, DocumentFixtures::docx());

        $this->actingAs($participant)
            ->get(route('templates.preview', $template))
            ->assertOk()
            ->assertSee('Loading document preview...')
            ->assertSee('Uploaded by')
            ->assertSee('Responsible office');

        $this->get(route('templates.preview.content', $template))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')
            ->assertHeader('Content-Disposition', 'inline; filename=celp-requirements.docx');

        $this->get(route('templates.download', $template))
            ->assertOk();
    }

    public function test_guests_cannot_preview_or_download_templates(): void
    {
        $template = Template::create([
            'original_name' => 'guest-check.pdf',
            'file_path' => 'templates/guest-check.pdf',
            'uploaded_by' => User::factory()->create()->id,
            'source' => 'celp',
        ]);

        $this->get(route('templates.preview', $template))->assertRedirect(route('login'));
        $this->get(route('templates.preview.content', $template))->assertRedirect(route('login'));
        $this->get(route('templates.download', $template))->assertRedirect(route('login'));
    }

    private function templateUpload(string $name, string $bytes): UploadedFile
    {
        // Laravel's fake normally guesses MIME from the name, bypassing content detection.
        return UploadedFile::fake()->createWithContent($name, $bytes)
            ->mimeType((new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes));
    }

    private function templateUploadedBy(User $uploader): Template
    {
        return Template::create([
            'original_name' => 'requirements-'.$uploader->id.'.pdf',
            'file_path' => 'templates/requirements-'.$uploader->id.'.pdf',
            'uploaded_by' => $uploader->id,
            'source' => $uploader->role === 'csa_director' ? 'csa' : 'celp',
        ]);
    }
}
