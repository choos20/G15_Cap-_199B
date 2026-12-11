<?php

namespace Tests\Feature;

use App\Mail\AccountCreated;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ParticipantIdAccountEditTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('role')->default('participant');
            $table->string('id_number')->nullable();
            $table->string('participant_type')->nullable();
            $table->string('affiliation')->nullable();
            $table->string('program')->nullable();
            $table->string('employment_type')->nullable();
            $table->unsignedSmallInteger('year_graduated')->nullable();
            $table->string('org_college')->nullable();
            $table->string('first_name')->nullable();
            $table->string('middle_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('suffix')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->string('organization_name')->nullable();
            $table->string('org_acronym')->nullable();
            $table->string('office_acronym', 32)->nullable();
            $table->string('org_logo')->nullable();
            $table->binary('org_logo_data')->nullable();
            $table->string('org_logo_mime')->nullable();
            $table->string('org_classification')->nullable();
            $table->text('org_description')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->timestamp('privacy_notice_required_at')->nullable();
            $table->timestamp('privacy_notice_prelogin_shown_at')->nullable();
            $table->unsignedBigInteger('privacy_notice_prelogin_shown_by')->nullable();
            $table->timestamp('privacy_notice_accepted_at')->nullable();
            $table->string('privacy_notice_version', 20)->nullable();
            $table->string('privacy_notice_ip', 45)->nullable();
            $table->text('privacy_notice_user_agent')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable();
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
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        (require database_path('migrations/2026_11_23_000001_create_academic_catalog_tables.php'))->up();
        (require database_path('migrations/2026_12_07_000005_add_logo_data_to_academic_departments.php'))->up();
        $college = DB::table('academic_departments')->insertGetId(['code' => 'COECS', 'name' => 'College of Engineering and Computer Studies']);
        $business = DB::table('academic_departments')->insertGetId(['code' => 'CBA', 'name' => 'College of Business']);
        DB::table('academic_programs')->insert([
            ['department_id' => $college, 'code' => 'BSIT', 'name' => 'Bachelor of Science in Information Technology'],
            ['department_id' => $college, 'code' => 'BSCE', 'name' => 'Bachelor of Science in Civil Engineering'],
            ['department_id' => $business, 'code' => 'BSBA', 'name' => 'Bachelor of Science in Business Administration'],
        ]);
    }

    public function test_celp_staff_can_complete_and_validate_participant_id_in_account_edit(): void
    {
        $participant = User::factory()->create([
            'role' => 'participant',
            'participant_type' => 'student',
            'id_number' => null,
        ]);
        $anotherParticipant = User::factory()->create([
            'role' => 'participant',
            'id_number' => 'STU-001',
        ]);
        $head = User::factory()->create(['role' => 'celp_head']);

        $this->actingAs($head)
            ->post(route('users.update', $participant), ['id_number' => ''])
            ->assertSessionHasErrors('id_number');
        $this->post(route('users.update', $participant), ['id_number' => $anotherParticipant->id_number])
            ->assertSessionHasErrors('id_number');

        foreach (['celp_head', 'coordinator', 'celp_secretary'] as $role) {
            $editor = User::factory()->create(['role' => $role]);

            $this->actingAs($editor)
                ->get(route('users.edit', $participant))
                ->assertOk()
                ->assertSee('Student ID No.')
                ->assertSee('name="id_number"', false)
                ->assertSee('Required for matching this participant to the attendance CSV roster.');

            $this->post(route('users.update', $participant), [
                'id_number' => '00123-A',
                'email' => $participant->email,
                'email_confirmation' => $participant->email,
                'first_name' => $participant->first_name ?: 'Participant',
            ])
                ->assertRedirect(route('users.edit', $participant))
                ->assertSessionHasNoErrors();

            $this->assertDatabaseHas('users', [
                'id' => $participant->id,
                'id_number' => '00123-A',
            ]);
        }

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'account.participant_id_changed',
            'subject_id' => $participant->id,
        ]);
    }

    public function test_staff_can_complete_missing_academic_details_and_normalize_full_names(): void
    {
        $participant = User::factory()->create(['role' => 'participant', 'id_number' => '00123', 'first_name' => 'Student']);

        foreach (['celp_head', 'coordinator', 'celp_secretary'] as $role) {
            $editor = User::factory()->create(['role' => $role]);
            $this->actingAs($editor)->get(route('users.edit', $participant))
                ->assertOk()->assertSee('name="participant_type"', false)->assertSee('name="affiliation"', false)->assertSee('name="program"', false);
            $this->post(route('users.update', $participant), [
                'academic_details' => '1', 'participant_type' => 'student', 'id_number' => '00123',
                'affiliation' => ' college of engineering and computer studies ',
                'program' => ' bachelor of science in information technology ',
                'email' => $participant->email, 'email_confirmation' => $participant->email,
                'first_name' => 'Student',
            ])->assertSessionHasNoErrors()->assertRedirect(route('users.edit', $participant));
            $this->assertDatabaseHas('users', ['id' => $participant->id, 'participant_type' => 'student', 'affiliation' => 'COECS', 'program' => 'BSIT']);
        }
        $this->assertDatabaseHas('audit_logs', ['action' => 'account.academic_details_changed', 'subject_id' => $participant->id]);
    }

    public function test_celp_staff_can_correct_a_saved_program_and_reload_it_without_changing_other_details(): void
    {
        $participant = User::factory()->create([
            'role' => 'participant', 'id_number' => '00123', 'participant_type' => 'student',
            'affiliation' => 'COECS', 'program' => 'BSIT', 'name' => 'Program Student',
            'first_name' => 'Program', 'last_name' => 'Student',
            'organization_name' => 'Legacy organization value', 'org_description' => 'Retain existing information',
        ]);
        $email = $participant->email;
        $verifiedAt = $participant->email_verified_at;

        foreach ([['celp_head', 'COECS', 'BSCE'], ['coordinator', 'CBA', 'BSBA'], ['celp_secretary', 'COECS', 'BSIT']] as [$role, $college, $program]) {
            $editor = User::factory()->create(['role' => $role]);
            $this->actingAs($editor)->post(route('users.update', $participant), [
                'academic_details' => '1', 'id_number' => '00123', 'participant_type' => 'student',
                'affiliation' => $college, 'program' => $program,
                'first_name' => 'Program', 'last_name' => 'Student', 'email' => $email,
            ])->assertSessionHasNoErrors()->assertRedirect(route('users.edit', $participant));

            $this->assertDatabaseHas('users', [
                'id' => $participant->id, 'program' => $program, 'affiliation' => $college,
                'id_number' => '00123', 'name' => 'Program Student', 'email' => $email,
                'role' => 'participant', 'organization_name' => 'Legacy organization value',
                'org_description' => 'Retain existing information',
            ]);
            $this->assertTrue($participant->fresh()->email_verified_at->equalTo($verifiedAt));
            $page = $this->get(route('users.edit', $participant))->assertOk();
            $document = new \DOMDocument;
            @$document->loadHTML($page->getContent());
            $xpath = new \DOMXPath($document);
            $this->assertSame($program, $xpath->evaluate('string(//select[@id="program"]/option[@selected]/@value)'));
        }
    }

    public function test_program_must_belong_to_the_selected_college_and_student_details_are_required(): void
    {
        $participant = User::factory()->create(['role' => 'participant', 'id_number' => '00123']);
        $editor = User::factory()->create(['role' => 'coordinator']);
        $this->actingAs($editor)->post(route('users.update', $participant), [
            'id_number' => '00123', 'participant_type' => 'student', 'affiliation' => 'CBA', 'program' => 'BSIT',
        ])->assertSessionHasErrors('program');
        $this->post(route('users.update', $participant), [
            'id_number' => '00123', 'participant_type' => 'student', 'affiliation' => 'COECS',
        ])->assertSessionHasErrors('program');
        $this->post(route('users.update', $participant), [
            'id_number' => '00123', 'participant_type' => 'student', 'affiliation' => ['COECS'], 'program' => 'BSIT',
        ])->assertSessionHasErrors('affiliation');
        $this->assertNull($participant->fresh()->program);
    }

    public function test_employee_and_alumni_details_follow_the_selected_type(): void
    {
        $participant = User::factory()->create(['role' => 'participant', 'id_number' => '00123', 'participant_type' => 'student', 'program' => 'BSIT', 'affiliation' => 'COECS']);
        $editor = User::factory()->create(['role' => 'celp_secretary']);
        $this->actingAs($editor)->post(route('users.update', $participant), [
            'id_number' => '00123', 'participant_type' => 'employee', 'affiliation' => 'COECS',
        ])->assertSessionHasErrors('employment_type');
        $this->post(route('users.update', $participant), [
            'id_number' => '00123', 'participant_type' => 'employee', 'affiliation' => 'COECS', 'employment_type' => 'teaching', 'program' => 'obsolete hidden input',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $participant->id, 'participant_type' => 'employee', 'program' => null, 'employment_type' => 'teaching']);
        $this->post(route('users.update', $participant), [
            'id_number' => '00123', 'participant_type' => 'alumni', 'affiliation' => 'COECS', 'program' => 'BSCE', 'year_graduated' => now()->year + 1,
        ])->assertSessionHasErrors('year_graduated');
        $this->post(route('users.update', $participant), [
            'id_number' => '00123', 'participant_type' => 'alumni', 'affiliation' => 'COECS', 'program' => 'BSCE', 'year_graduated' => 2020,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $participant->id, 'participant_type' => 'alumni', 'program' => 'BSCE', 'employment_type' => null, 'year_graduated' => 2020]);
    }

    public function test_participants_cannot_modify_their_own_academic_details(): void
    {
        $participant = User::factory()->create(['role' => 'participant', 'id_number' => '00123']);
        $this->actingAs($participant)->get(route('users.edit', $participant))->assertOk()->assertDontSee('name="participant_type"', false);
        $this->post(route('users.update', $participant), [
            'id_number' => '00123', 'participant_type' => 'student', 'affiliation' => 'COECS', 'program' => 'BSIT',
        ])->assertForbidden();
        $this->assertNull($participant->fresh()->affiliation);
    }

    public function test_catalog_is_staff_managed_and_inactive_programs_cannot_be_newly_assigned(): void
    {
        $editor = User::factory()->create(['role' => 'coordinator']);
        $catalogPage = $this->actingAs($editor)->get(route('academic-catalog.index'))
            ->assertOk()
            ->assertSee('Colleges &amp; programs', false)
            ->assertSee('COECS.jpg')
            ->assertSee('CBA.jpg')
            ->assertDontSee('data-catalog-logo-open', false);
        $logoColumn = strpos($catalogPage->getContent(), 'class="ac-col-logo">Logo</th>');
        $codeColumn = strpos($catalogPage->getContent(), 'class="ac-col-code">College code</th>');
        $this->assertNotFalse($logoColumn);
        $this->assertNotFalse($codeColumn);
        $this->assertLessThan($codeColumn, $logoColumn, 'The college logo column should appear before its acronym.');
        $this->post(route('academic-catalog.store', 'departments'), ['code' => ' cas ', 'name' => 'College of Arts and Sciences'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('academic_departments', ['code' => 'CAS']);
        $departmentId = DB::table('academic_departments')->where('code', 'CAS')->value('id');
        $this->post(route('academic-catalog.store', 'programs'), ['code' => 'bsbio', 'name' => 'BS Biology', 'department_id' => $departmentId])->assertSessionHasNoErrors();
        $programId = DB::table('academic_programs')->where('code', 'BSBIO')->value('id');
        $this->put(route('academic-catalog.update', ['programs', $programId]), ['name' => 'Bachelor of Science in Biology', 'is_active' => '0'])->assertSessionHasNoErrors();
        $this->post(route('academic-catalog.store', 'departments'), ['code' => 'cas', 'name' => 'Duplicate College'])->assertSessionHasErrors('code');
        $participant = User::factory()->create(['role' => 'participant', 'id_number' => '00123']);
        $this->post(route('users.update', $participant), ['id_number' => '00123', 'participant_type' => 'student', 'affiliation' => 'CAS', 'program' => 'BSBIO'])->assertSessionHasErrors('program');
        foreach (['participant', 'student_org', 'college_department', 'csa_director'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get(route('academic-catalog.index'))->assertForbidden();
            $this->post(route('academic-catalog.store', 'departments'), ['code' => 'BAD', 'name' => 'Unauthorized'])->assertForbidden();
            $this->put(route('academic-catalog.update', ['programs', $programId]), ['name' => 'Unauthorized', 'is_active' => '1'])->assertForbidden();
        }
        $this->assertDatabaseHas('academic_programs', ['id' => $programId, 'code' => 'BSBIO', 'is_active' => false]);
    }

    public function test_staff_can_archive_catalog_entries_without_deleting_records(): void
    {
        $editor = User::factory()->create(['role' => 'coordinator']);
        $participant = User::factory()->create([
            'role' => 'participant',
            'participant_type' => 'student',
            'affiliation' => 'COECS',
            'program' => 'BSIT',
        ]);
        $collegeId = DB::table('academic_departments')->where('code', 'COECS')->value('id');
        $programId = DB::table('academic_programs')->where('code', 'BSIT')->value('id');

        $this->actingAs(User::factory()->create(['role' => 'participant']))
            ->delete(route('academic-catalog.destroy', ['programs', $programId]))
            ->assertForbidden();

        $this->actingAs($editor)
            ->delete(route('academic-catalog.destroy', ['departments', $collegeId]))
            ->assertSessionHasErrors('catalog');
        $this->assertDatabaseHas('academic_departments', ['id' => $collegeId, 'is_active' => true]);

        $this->actingAs($editor)
            ->delete(route('academic-catalog.destroy', ['programs', $programId]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('academic-catalog.index', ['tab' => 'programs']));
        $this->assertDatabaseHas('academic_programs', ['id' => $programId, 'is_active' => false]);
        $this->assertDatabaseHas('academic_programs', ['id' => $programId, 'code' => 'BSIT']);
        $this->assertSame('BSIT', $participant->fresh()->program);
        $this->assertDatabaseHas('audit_logs', ['action' => 'academic_catalog.archived']);

        DB::table('academic_programs')->where('department_id', $collegeId)->update(['is_active' => false]);
        $this->actingAs($editor)
            ->delete(route('academic-catalog.destroy', ['departments', $collegeId]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('academic-catalog.index', ['tab' => 'departments']));
        $this->assertDatabaseHas('academic_departments', ['id' => $collegeId, 'is_active' => false]);
    }

    public function test_archived_catalog_entries_are_separated_from_the_current_directory(): void
    {
        $editor = User::factory()->create(['role' => 'coordinator']);
        $archivedCollegeId = DB::table('academic_departments')->insertGetId([
            'code' => 'OLD', 'name' => 'Archived College', 'is_active' => false,
        ]);
        DB::table('academic_programs')->insert([
            'department_id' => $archivedCollegeId, 'code' => 'OLDPROGRAM',
            'name' => 'Archived Program', 'is_active' => false,
        ]);

        $page = $this->actingAs($editor)->get(route('academic-catalog.index'))
            ->assertOk()->assertSee('Current entries')->assertSee('Archived');

        $document = new \DOMDocument;
        @$document->loadHTML($page->getContent());
        $xpath = new \DOMXPath($document);
        $archivedRow = $xpath->query('//tr[@data-catalog-row and @data-id="'.$archivedCollegeId.'"]')->item(0);

        $this->assertNotNull($archivedRow);
        $this->assertTrue($archivedRow->hasAttribute('hidden'), 'Archived colleges should not clutter the default directory view.');
        $this->assertSame('page', $xpath->evaluate('string(//a[@data-catalog-view="active"]/@aria-current)'));

        $archivePage = $this->get(route('academic-catalog.archived', ['tab' => 'departments']))
            ->assertOk()->assertSee('Archived');
        @$document->loadHTML($archivePage->getContent());
        $xpath = new \DOMXPath($document);
        $archivedRow = $xpath->query('//tr[@data-catalog-row and @data-id="'.$archivedCollegeId.'"]')->item(0);
        $this->assertNotNull($archivedRow);
        $this->assertFalse($archivedRow->hasAttribute('hidden'), 'Archived colleges should appear on the dedicated archive page.');
        $this->assertSame('page', $xpath->evaluate('string(//a[@data-catalog-view="archived"]/@aria-current)'));
    }

    public function test_only_celp_head_can_replace_and_remove_college_logos(): void
    {
        $head = User::factory()->create(['role' => 'celp_head']);
        $coordinator = User::factory()->create(['role' => 'coordinator']);
        $collegeId = DB::table('academic_departments')->where('code', 'COECS')->value('id');
        $image = $this->fakePng(300, 300);
        $imageBytes = $image->get();

        $this->actingAs($head)->get(route('academic-catalog.index'))
            ->assertOk()->assertSee('data-catalog-logo-open', false)
            ->assertSee('data-catalog-logo-canvas', false)
            ->assertSee('Save cropped logo')
            ->assertSee('Remove logo');

        $this->actingAs($coordinator)->post(route('academic-catalog.logo.update', $collegeId), ['logo' => $this->fakePng(300, 300)])
            ->assertForbidden();
        $this->actingAs($head)->post(route('academic-catalog.logo.update', $collegeId), ['logo' => $image])
            ->assertRedirect(route('academic-catalog.index', ['tab' => 'departments']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('academic_departments', [
            'id' => $collegeId, 'logo_data' => base64_encode($imageBytes),
            'logo_mime' => 'image/png', 'logo_removed' => false,
        ]);

        $this->actingAs($coordinator)->get(route('academic-catalog.logo.show', $collegeId))
            ->assertOk()->assertHeader('Content-Type', 'image/png')->assertContent($imageBytes);
        $this->actingAs($coordinator)->get(route('academic-catalog.index'))
            ->assertSee(route('academic-catalog.logo.show', $collegeId), false);

        $this->actingAs($coordinator)->delete(route('academic-catalog.logo.destroy', $collegeId))->assertForbidden();
        $this->actingAs($head)->delete(route('academic-catalog.logo.destroy', $collegeId))
            ->assertRedirect(route('academic-catalog.index', ['tab' => 'departments']));
        $this->assertDatabaseHas('academic_departments', [
            'id' => $collegeId, 'logo_data' => null, 'logo_mime' => null, 'logo_removed' => true,
        ]);
        $this->actingAs($head)->get(route('academic-catalog.index'))
            ->assertDontSee(route('academic-catalog.logo.show', $collegeId), false)
            ->assertSee('class="ac-logo-fallback"', false);
        $this->assertDatabaseHas('audit_logs', ['action' => 'academic_catalog.logo_updated']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'academic_catalog.logo_removed']);
    }

    public function test_existing_inactive_and_legacy_values_can_be_preserved(): void
    {
        DB::table('academic_programs')->where('code', 'BSIT')->update(['is_active' => false]);
        $participant = User::factory()->create(['role' => 'participant', 'id_number' => '00123', 'participant_type' => 'student', 'affiliation' => 'COECS', 'program' => 'BSIT']);
        $editor = User::factory()->create(['role' => 'coordinator']);
        $this->actingAs($editor)->post(route('users.update', $participant), ['id_number' => '00123', 'participant_type' => 'student', 'affiliation' => 'COECS', 'program' => 'BSIT'])->assertSessionHasNoErrors();
        $this->assertSame('BSIT', $participant->fresh()->program);
    }

    public function test_catalog_availability_is_saved_and_validation_keeps_the_correct_editor_context(): void
    {
        $editor = User::factory()->create(['role' => 'coordinator']);
        $this->actingAs($editor)->post(route('academic-catalog.store', 'departments'), [
            'code' => 'COL', 'name' => 'College of Law', 'is_active' => '0',
        ])->assertSessionHasNoErrors()->assertRedirect(route('academic-catalog.index', ['tab' => 'departments']));
        $this->assertDatabaseHas('academic_departments', ['code' => 'COL', 'is_active' => false]);
        $this->post(route('academic-catalog.store', 'departments'), [
            'code' => 'INVALID', 'name' => 'Invalid availability', 'is_active' => 'other',
        ])->assertSessionHasErrors('is_active');
        $this->assertDatabaseMissing('academic_departments', ['code' => 'INVALID']);

        $programId = DB::table('academic_programs')->where('code', 'BSIT')->value('id');
        $pageUrl = route('academic-catalog.index', ['tab' => 'programs']);
        $this->from($pageUrl)->put(route('academic-catalog.update', ['programs', $programId]), [
            '_catalog_kind' => 'programs', '_catalog_id' => (string) $programId,
            'code' => 'CHANGED', 'name' => 'Bachelor of Science in Civil Engineering', 'is_active' => '0',
        ])->assertSessionHasErrors('name')->assertRedirect($pageUrl);
        $page = $this->get($pageUrl)->assertOk();
        $document = new \DOMDocument;
        @$document->loadHTML($page->getContent());
        $xpath = new \DOMXPath($document);
        $data = json_decode($xpath->evaluate('string(//script[@data-catalog-data])'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('programs', $data['oldInput']['kind']);
        $this->assertSame((string) $programId, $data['oldInput']['id']);
        $this->assertSame('Bachelor of Science in Civil Engineering', $data['oldInput']['name']);
        $this->assertSame('0', $data['oldInput']['is_active']);
        $this->assertDatabaseHas('academic_programs', ['id' => $programId, 'code' => 'BSIT', 'is_active' => true]);
    }

    public function test_unchanged_participant_submission_does_not_touch_timestamp_or_audit_log(): void
    {
        $participant = User::factory()->create([
            'role' => 'participant',
            'id_number' => '00123',
            'participant_type' => 'student',
            'affiliation' => 'COECS',
            'program' => 'BSIT',
        ]);
        $savedAt = now()->subDay()->startOfSecond();
        $participant->forceFill(['updated_at' => $savedAt])->saveQuietly();
        $participant->refresh();
        $secretary = User::factory()->create(['role' => 'celp_secretary']);

        $this->actingAs($secretary)
            ->post(route('users.update', $participant), [
                'academic_details' => '1',
                'id_number' => ' 00123 ',
                'participant_type' => 'student',
                'affiliation' => ' COECS ',
                'program' => ' BSIT ',
            ])
            ->assertRedirect(route('users.edit', $participant))
            ->assertSessionHas('status', 'No changes detected.');

        $fresh = $participant->fresh();
        $this->assertTrue($fresh->updated_at->equalTo($savedAt));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_valid_participant_update_records_authorized_changes_without_sensitive_values(): void
    {
        $participant = User::factory()->create([
            'role' => 'participant',
            'id_number' => '00123',
            'participant_type' => 'student',
            'affiliation' => 'COECS',
            'program' => 'BSIT',
        ]);
        $savedAt = now()->subDay()->startOfSecond();
        $participant->forceFill(['updated_at' => $savedAt])->saveQuietly();
        $secretary = User::factory()->create(['role' => 'celp_secretary']);

        $this->actingAs($secretary)
            ->post(route('users.update', $participant), [
                'academic_details' => '1',
                'id_number' => '00124',
                'participant_type' => 'student',
                'affiliation' => 'CBA',
                'program' => 'BSBA',
            ])
            ->assertRedirect(route('users.edit', $participant))
            ->assertSessionHas('status', 'Participant profile updated successfully.');

        $this->assertDatabaseHas('users', [
            'id' => $participant->id,
            'id_number' => '00124',
            'affiliation' => 'CBA',
            'program' => 'BSBA',
        ]);
        $this->assertTrue($participant->fresh()->updated_at->greaterThan($savedAt));

        $log = DB::table('audit_logs')->where('action', 'account.participant_profile_updated')->first();
        $this->assertNotNull($log);
        $this->assertSame($secretary->id, $log->actor_id);
        $this->assertSame('celp_secretary', $log->actor_role);
        $this->assertSame($participant->id, $log->subject_id);
        $context = json_decode($log->context, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($participant->id, $context['participant_id']);
        $this->assertContains('affiliation', $context['modified_fields']);
        $this->assertSame('COECS', $context['changes']['affiliation']['previous']);
        $this->assertSame('CBA', $context['changes']['affiliation']['updated']);
        $this->assertArrayNotHasKey('id_number', $context['changes']);
    }

    public function test_head_can_save_a_legacy_name_display_without_creating_a_change(): void
    {
        $participant = User::factory()->create([
            'role' => 'participant',
            'name' => 'Legacy Participant',
            'first_name' => null,
            'middle_name' => null,
            'last_name' => null,
            'suffix' => null,
            'id_number' => '00123',
            'participant_type' => 'student',
            'affiliation' => 'COECS',
            'program' => 'BSIT',
        ]);
        $savedAt = now()->subDay()->startOfSecond();
        $participant->forceFill(['updated_at' => $savedAt])->saveQuietly();
        $head = User::factory()->create(['role' => 'celp_head']);

        $this->actingAs($head)
            ->post(route('users.update', $participant), [
                'first_name' => ' Legacy Participant ',
                'middle_name' => '',
                'last_name' => '',
                'suffix' => '',
                'email' => ' '.$participant->email.' ',
                'id_number' => '00123',
                'academic_details' => '1',
                'participant_type' => 'student',
                'affiliation' => 'COECS',
                'program' => 'BSIT',
            ])
            ->assertRedirect(route('users.edit', $participant))
            ->assertSessionHas('status', 'No changes detected.');

        $this->assertTrue($participant->fresh()->updated_at->equalTo($savedAt));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_reverted_or_whitespace_only_values_are_treated_as_unchanged(): void
    {
        $participant = User::factory()->create([
            'role' => 'participant',
            'id_number' => '00123',
            'participant_type' => 'student',
            'affiliation' => 'COECS',
            'program' => 'BSIT',
        ]);
        $savedAt = now()->subDay()->startOfSecond();
        $participant->forceFill(['updated_at' => $savedAt])->saveQuietly();
        $secretary = User::factory()->create(['role' => 'celp_secretary']);

        $this->actingAs($secretary)->post(route('users.update', $participant), [
            'academic_details' => '1',
            'id_number' => '00123',
            'participant_type' => 'student',
            'affiliation' => 'COECS',
            'program' => 'BSIT',
        ])->assertSessionHas('status', 'No changes detected.');

        $this->assertTrue($participant->fresh()->updated_at->equalTo($savedAt));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_unauthorized_identity_fields_are_ignored_and_cannot_create_a_false_success(): void
    {
        $participant = User::factory()->create([
            'role' => 'participant',
            'id_number' => '00123',
            'first_name' => 'Original',
            'name' => 'Original Participant',
        ]);
        $savedAt = now()->subDay()->startOfSecond();
        $participant->forceFill(['updated_at' => $savedAt])->saveQuietly();
        $coordinator = User::factory()->create(['role' => 'coordinator']);

        $this->actingAs($coordinator)
            ->post(route('users.update', $participant), [
                'id_number' => '00123',
                'email' => 'unauthorized@example.com',
                'first_name' => 'Hacker',
            ])
            ->assertRedirect(route('users.edit', $participant))
            ->assertSessionHas('status', 'No changes detected.');

        $fresh = $participant->fresh();
        $this->assertSame('Original Participant', $fresh->name);
        $this->assertNotSame('unauthorized@example.com', $fresh->email);
        $this->assertTrue($fresh->updated_at->equalTo($savedAt));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_validation_failure_does_not_update_timestamp_or_audit_log(): void
    {
        $participant = User::factory()->create([
            'role' => 'participant',
            'id_number' => '00123',
            'participant_type' => 'student',
            'affiliation' => 'COECS',
            'program' => 'BSIT',
        ]);
        $savedAt = now()->subDay()->startOfSecond();
        $participant->forceFill(['updated_at' => $savedAt])->saveQuietly();
        $secretary = User::factory()->create(['role' => 'celp_secretary']);

        $this->actingAs($secretary)
            ->post(route('users.update', $participant), [
                'academic_details' => '1',
                'id_number' => '00124',
                'participant_type' => 'student',
                'affiliation' => 'CBA',
                'program' => 'BSIT',
            ])
            ->assertSessionHasErrors('program');

        $this->assertSame('COECS', $participant->fresh()->affiliation);
        $this->assertTrue($participant->fresh()->updated_at->equalTo($savedAt));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_failed_database_update_returns_failure_notification_and_rolls_back_audit(): void
    {
        $participant = User::factory()->create([
            'role' => 'participant',
            'id_number' => '00123',
            'participant_type' => 'student',
            'affiliation' => 'COECS',
            'program' => 'BSIT',
        ]);
        $savedAt = now()->subDay()->startOfSecond();
        $participant->forceFill(['updated_at' => $savedAt])->saveQuietly();
        $secretary = User::factory()->create(['role' => 'celp_secretary']);
        $eventName = 'eloquent.saving: '.User::class;
        Event::listen($eventName, function (User $model) use ($participant): void {
            if ($model->is($participant) && $model->isDirty('affiliation')) {
                throw new \RuntimeException('Simulated profile persistence failure.');
            }
        });

        try {
            $this->actingAs($secretary)
                ->post(route('users.update', $participant), [
                    'academic_details' => '1',
                    'id_number' => '00123',
                    'participant_type' => 'student',
                    'affiliation' => 'CBA',
                    'program' => 'BSBA',
                ])
                ->assertRedirect(route('users.edit', $participant))
                ->assertSessionHas('error', 'Unable to update participant profile. Please try again.');
        } finally {
            Event::forget($eventName);
        }

        $fresh = $participant->fresh();
        $this->assertSame('COECS', $fresh->affiliation);
        $this->assertSame('BSIT', $fresh->program);
        $this->assertTrue($fresh->updated_at->equalTo($savedAt));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_stale_profile_version_returns_a_conflict_without_overwriting_newer_values(): void
    {
        $participant = User::factory()->create([
            'role' => 'participant',
            'id_number' => '00123',
            'participant_type' => 'student',
            'affiliation' => 'COECS',
            'program' => 'BSIT',
        ]);
        $participant->forceFill(['updated_at' => now()->subMinute()])->saveQuietly();
        $profileVersion = $participant->fresh()->updated_at?->toISOString();
        $participant->forceFill(['affiliation' => 'CBA', 'program' => 'BSBA'])->saveQuietly();
        $secretary = User::factory()->create(['role' => 'celp_secretary']);

        $this->actingAs($secretary)
            ->post(route('users.update', $participant), [
                '_profile_version' => $profileVersion,
                'academic_details' => '1',
                'id_number' => '00123',
                'participant_type' => 'student',
                'affiliation' => 'COECS',
                'program' => 'BSIT',
            ])
            ->assertRedirect(route('users.edit', $participant))
            ->assertSessionHas('conflict', 'This participant profile was changed by another authorized user. Your changes were not saved. Review the latest values before trying again.');

        $this->assertDatabaseHas('users', [
            'id' => $participant->id,
            'affiliation' => 'CBA',
            'program' => 'BSBA',
        ]);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_profile_edit_form_seeds_change_detection_and_disables_save_by_default(): void
    {
        $participant = User::factory()->create([
            'role' => 'participant',
            'id_number' => '00123',
            'participant_type' => 'student',
            'affiliation' => 'COECS',
            'program' => 'BSIT',
        ]);
        $secretary = User::factory()->create(['role' => 'celp_secretary']);

        $this->actingAs($secretary)
            ->get(route('users.edit', $participant))
            ->assertOk()
            ->assertSee('data-change-detection', false)
            ->assertSee('data-change-submit disabled', false)
            ->assertSee('You have unsaved changes')
            ->assertSee('Back to Manage Accounts')
            ->assertDontSee('Back to user list')
            ->assertSee('data-profile-confirm', false)
            ->assertSee('Save changes?', false)
            ->assertSee('Confirm &amp; Save', false)
            ->assertSee('Discard Changes', false)
            ->assertSee('Keep Editing', false)
            ->assertSee('This update will be recorded in the system', false)
            ->assertSee('Summary of changes', false)
            ->assertSee('Saving changes...', false)
            ->assertSee('audit logs.', false)
            ->assertSee('profile-change-detection.js', false);
    }

    public function test_account_creation_uses_the_same_catalog_validation_and_normalization(): void
    {
        Mail::fake();
        $editor = User::factory()->create(['role' => 'coordinator']);
        $payload = [
            'username' => 'catalog.student', 'firstname' => 'Catalog', 'lastname' => 'Student',
            'email' => 'catalog.student@gmail.com', 'email_confirmation' => 'catalog.student@gmail.com',
            'role' => 'participant', 'participant_type' => 'student', 'id_number' => '000765',
            'affiliation' => 'COECS', 'program' => 'BSBA',
            'privacy_notice_shown' => '1',
        ];
        $mismatchedEmailPayload = $payload;
        $mismatchedEmailPayload['program'] = 'BSIT';
        $mismatchedEmailPayload['email_confirmation'] = 'different@example.com';
        $this->actingAs($editor)
            ->post(route('users.store'), $mismatchedEmailPayload)
            ->assertSessionHasErrors('email');
        $this->actingAs($editor)->post(route('users.store'), $payload)->assertSessionHasErrors('program');
        $payload['affiliation'] = ' college of engineering and computer studies ';
        $payload['program'] = ' bachelor of science in information technology ';
        $this->post(route('users.store'), $payload)->assertSessionHasNoErrors()->assertRedirect(route('users.created'));
        $this->assertDatabaseHas('users', ['username' => 'catalog.student', 'participant_type' => 'student', 'affiliation' => 'COECS', 'program' => 'BSIT', 'id_number' => '000765']);
        $created = User::where('username', 'catalog.student')->firstOrFail();
        $this->assertTrue((bool) $created->must_change_password);
        $this->assertNull($created->email_verified_at);
        Mail::assertSent(AccountCreated::class, fn (AccountCreated $mail) =>
            strlen($mail->plainPassword) === 8 && \Illuminate\Support\Facades\Hash::check($mail->plainPassword, $created->password)
        );

        Mail::fake();
        $this->post(route('users.password.reset', $created))->assertSessionHasNoErrors();
        $created->refresh();
        $this->assertTrue((bool) $created->must_change_password);
        Mail::assertSent(AccountCreated::class, fn (AccountCreated $mail) =>
            strlen($mail->plainPassword) === 8 && \Illuminate\Support\Facades\Hash::check($mail->plainPassword, $created->password)
        );
    }

    public function test_account_creation_rejects_an_email_domain_that_cannot_receive_mail(): void
    {
        $editor = User::factory()->create(['role' => 'coordinator']);
        $payload = [
            'username' => 'invalid.domain.student',
            'firstname' => 'Invalid',
            'lastname' => 'Domain',
            'email' => 'invalid.domain.student@not-a-real-projectlink-domain.invalid',
            'email_confirmation' => 'invalid.domain.student@not-a-real-projectlink-domain.invalid',
            'role' => 'participant',
            'participant_type' => 'student',
            'id_number' => '000999',
            'affiliation' => 'COECS',
            'program' => 'BSBA',
            'privacy_notice_shown' => '1',
        ];

        $this->actingAs($editor)
            ->post(route('users.store'), $payload)
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['username' => 'invalid.domain.student']);
    }

    public function test_office_acronym_is_optional_and_saved_in_uppercase_for_staff_accounts(): void
    {
        Mail::fake();
        $head = User::factory()->create([
            'role' => 'celp_head',
            'privacy_notice_accepted_at' => now(),
            'privacy_notice_version' => '1.0',
        ]);
        $common = [
            'firstname' => 'CELP', 'lastname' => 'Reviewer',
            'email_confirmation' => 'reviewer@gmail.com',
            'organization_name' => 'Center for Community Extension, Linkages, and Partnerships',
        ];

        $this->actingAs($head)->post(route('users.store'), array_merge($common, [
            'username' => 'celp.secretary', 'email' => 'reviewer@gmail.com',
            'role' => 'celp_secretary', 'office_acronym' => '  cElP  ',
        ]))->assertSessionHasNoErrors()->assertRedirect(route('users.created'));

        $this->assertDatabaseHas('users', [
            'username' => 'celp.secretary',
            'office_acronym' => 'CELP',
        ]);

        $this->post(route('users.store'), array_merge($common, [
            'username' => 'celp.coordinator', 'email' => 'coordinator@gmail.com',
            'email_confirmation' => 'coordinator@gmail.com', 'role' => 'coordinator',
            'office_acronym' => 'CELP',
        ]))->assertSessionHasNoErrors()->assertRedirect(route('users.created'));

        $this->assertDatabaseHas('users', [
            'username' => 'celp.coordinator',
            'office_acronym' => 'CELP',
        ]);

        $this->post(route('users.store'), array_merge($common, [
            'username' => 'csa.director', 'email' => 'csa@gmail.com',
            'email_confirmation' => 'csa@gmail.com', 'role' => 'csa_director',
        ]))->assertSessionHasNoErrors()->assertRedirect(route('users.created'));

        $this->assertDatabaseHas('users', [
            'username' => 'csa.director',
            'office_acronym' => null,
        ]);
    }

    public function test_office_profile_fields_follow_the_target_account_role(): void
    {
        (require database_path('migrations/2026_12_07_000003_create_workflow_stage_assignments.php'))->up();
        $head = User::factory()->create(['role' => 'celp_head']);
        $this->actingAs($head);
        foreach (['celp_head', 'csa_director', 'coordinator', 'celp_secretary', 'student_org', 'college_department'] as $role) {
            $target = User::factory()->create(['role' => $role]);
            $page = $this->get(route('users.edit', $target))->assertOk();
            if (in_array($role, ['coordinator', 'celp_secretary'], true)) {
                $page->assertDontSee('name="org_logo"', false)->assertDontSee('name="org_description"', false)
                    ->assertSee('name="organization_name"', false)->assertSee('name="office_acronym"', false);
            } else {
                $page->assertSee('name="org_logo"', false)->assertSee('name="org_description"', false);
            }
        }
    }

    public function test_office_heads_can_save_replace_and_remove_their_logo_and_description(): void
    {
        $head = User::factory()->create(['role' => 'celp_head']);
        $this->actingAs($head);
        foreach (['celp_head', 'csa_director'] as $role) {
            $target = User::factory()->create(['role' => $role]);
            $identity = ['first_name' => $target->name, 'email' => $target->email];
            $this->post(route('users.update', $target), $identity + [
                'org_logo' => $this->fakePng(8, 8), 'org_description' => 'Our office profile.',
            ])->assertSessionHasNoErrors();
            $target->refresh();
            $originalLogo = $target->org_logo_data;
            $this->assertNotNull($originalLogo);
            $this->assertSame('Our office profile.', $target->org_description);
            $this->post(route('users.update', $target), $identity + ['org_logo' => $this->fakePng(12, 12)])
                ->assertSessionHasNoErrors();
            $this->assertNotSame($originalLogo, $target->fresh()->org_logo_data);
            $this->post(route('users.update', $target), $identity + ['remove_org_logo' => '1'])
                ->assertSessionHasNoErrors();
            $target->refresh();
            $this->assertNull($target->org_logo_data);
            $this->assertNull($target->org_logo);
            $this->assertSame('Our office profile.', $target->org_description);
        }
    }

    public function test_support_staff_cannot_change_logo_or_description_and_existing_data_is_preserved(): void
    {
        $head = User::factory()->create(['role' => 'celp_head']);
        $this->actingAs($head);
        foreach (['coordinator', 'celp_secretary'] as $role) {
            $target = User::factory()->create([
                'role' => $role, 'org_logo' => 'https://example.test/legacy.png', 'org_description' => 'Existing description',
            ]);
            $identity = ['first_name' => $target->name, 'email' => $target->email];
            $this->post(route('users.update', $target), $identity + ['office_acronym' => 'CELP'])
                ->assertSessionHasNoErrors();
            $this->post(route('users.update', $target), $identity + [
                'org_logo' => $this->fakePng(8, 8), 'org_description' => 'Disallowed description', 'remove_org_logo' => '1',
            ])->assertSessionHasErrors(['org_logo', 'org_description', 'remove_org_logo']);
            $this->delete(route('users.logo.remove', $target))->assertForbidden();
            $target->refresh();
            $this->assertSame('Existing description', $target->org_description);
            $this->assertSame('https://example.test/legacy.png', $target->org_logo);
        }
    }

    public function test_creation_allows_director_profile_but_rejects_support_staff_profile_fields(): void
    {
        Mail::fake();
        $head = User::factory()->create(['role' => 'celp_head']);
        $base = [
            'firstname' => 'Office', 'lastname' => 'Account', 'organization_name' => 'Institutional office',
            'org_description' => 'Office description.',
        ];
        $this->actingAs($head);
        foreach (['coordinator', 'celp_secretary', 'csa_director'] as $role) {
            $email = $role.'@gmail.com';
            $response = $this->post(route('users.store'), $base + [
                'username' => 'office.'.$role, 'email' => $email, 'email_confirmation' => $email,
                'role' => $role, 'org_logo' => $this->fakePng(8, 8),
            ]);
            if ($role === 'csa_director') {
                $response->assertSessionHasNoErrors()->assertRedirect(route('users.created'));
                $created = User::where('username', 'office.'.$role)->firstOrFail();
                $this->assertNotNull($created->org_logo_data);
                $this->assertSame('Office description.', $created->org_description);
            } else {
                $response->assertSessionHasErrors(['org_logo', 'org_description']);
                $this->assertDatabaseMissing('users', ['username' => 'office.'.$role]);
            }
        }
    }

    public function test_only_head_can_reassign_programs_and_matching_participant_profiles_move_together(): void
    {
        $program = DB::table('academic_programs')->where('code', 'BSIT')->first();
        $old = DB::table('academic_departments')->where('id', $program->department_id)->first();
        $new = DB::table('academic_departments')->where('code', 'CBA')->first();
        $participant = User::factory()->create(['role' => 'participant', 'affiliation' => $old->code, 'program' => $program->code]);
        $legacy = User::factory()->create(['role' => 'participant', 'affiliation' => $old->name, 'program' => $program->name]);
        $other = User::factory()->create(['role' => 'participant', 'affiliation' => $old->code, 'program' => 'BSCE']);
        $payload = ['name' => $program->name, 'is_active' => '1', 'department_id' => $new->id, 'original_department_id' => $old->id, 'confirm_reassignment' => '1', 'affected_participants' => 2];
        foreach (['coordinator', 'celp_secretary'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->put(route('academic-catalog.update', ['programs', $program->id]), $payload)->assertForbidden();
        }
        $head = User::factory()->create(['role' => 'celp_head']);
        $this->actingAs($head)->put(route('academic-catalog.update', ['programs', $program->id]), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('academic_programs', ['id' => $program->id, 'code' => 'BSIT', 'department_id' => $new->id]);
        foreach ([$participant, $legacy] as $user) {
            $this->assertDatabaseHas('users', ['id' => $user->id, 'affiliation' => 'CBA', 'program' => 'BSIT']);
        }
        $this->assertSame($old->code, $other->fresh()->affiliation);
        $log = DB::table('audit_logs')->where('action', 'academic_catalog.program_reassigned')->first();
        $this->assertNotNull($log);
        $context = json_decode($log->context, true);
        $this->assertSame($old->code, $context['from_college']);
        $this->assertSame('CBA', $context['to_college']);
        $this->assertSame(2, $context['affected_participants']);
    }

    public function test_reassignment_requires_confirmation_current_counts_and_an_active_destination(): void
    {
        $head = User::factory()->create(['role' => 'celp_head']);
        $program = DB::table('academic_programs')->where('code', 'BSIT')->first();
        $new = DB::table('academic_departments')->where('code', 'CBA')->first();
        $payload = ['name' => $program->name, 'is_active' => '1', 'department_id' => $new->id];
        $url = route('academic-catalog.update', ['programs', $program->id]);
        $this->actingAs($head)->put($url, $payload)->assertSessionHasErrors('department_id');
        $payload += ['confirm_reassignment' => '1', 'original_department_id' => $program->department_id, 'affected_participants' => 1];
        $this->put($url, $payload)->assertSessionHasErrors('department_id');
        $payload['affected_participants'] = 0;
        DB::table('academic_departments')->where('id', $new->id)->update(['is_active' => false]);
        $this->put($url, $payload)->assertSessionHasErrors('department_id');
        $this->assertDatabaseHas('academic_programs', ['id' => $program->id, 'department_id' => $program->department_id]);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'academic_catalog.program_reassigned']);
    }

    public function test_archived_program_can_be_corrected_and_reactivated_without_creating_a_duplicate(): void
    {
        $head = User::factory()->create(['role' => 'celp_head']);
        $program = DB::table('academic_programs')->where('code', 'BSIT')->first();
        $new = DB::table('academic_departments')->where('code', 'CBA')->first();
        DB::table('academic_programs')->where('id', $program->id)->update(['is_active' => false]);
        $this->actingAs($head)->post(route('academic-catalog.store', 'programs'), ['code' => $program->code, 'name' => $program->name, 'department_id' => $new->id])
            ->assertSessionHasErrors(['code', 'name']);
        $this->assertStringContainsString('Archived Programs', session('errors')->first('code'));
        $this->put(route('academic-catalog.update', ['programs', $program->id]), [
            'name' => $program->name, 'is_active' => '1', 'department_id' => $new->id,
            'confirm_reassignment' => '1', 'original_department_id' => $program->department_id, 'affected_participants' => 0,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('academic_programs', ['id' => $program->id, 'department_id' => $new->id, 'is_active' => true]);
        $this->assertSame(1, DB::table('academic_programs')->where('code', $program->code)->count());
    }

    private function fakePng(int $width, int $height): UploadedFile
    {
        $row = "\0".str_repeat("\0", $width * 4);
        $pixels = gzcompress(str_repeat($row, $height));
        $contents = "\x89PNG\r\n\x1a\n"
            .$this->pngChunk('IHDR', pack('NNCCCCC', $width, $height, 8, 6, 0, 0, 0))
            .$this->pngChunk('IDAT', $pixels)
            .$this->pngChunk('IEND', '');

        return UploadedFile::fake()->createWithContent('college-logo.png', $contents);
    }

    private function pngChunk(string $type, string $data): string
    {
        $chunk = $type.$data;

        return pack('N', strlen($data)).$chunk.pack('N', crc32($chunk));
    }
}
