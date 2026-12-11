<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Support\DocumentFixtures;

class AnnouncementAttachmentEditingTest extends AnnouncementCenterTest
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public'); Storage::fake('local');
        Schema::table('announcement_attachments', function (Blueprint $t) {
            $t->unsignedBigInteger('archived_by')->nullable();
            $t->string('file_disk')->nullable(); $t->string('file_mime')->nullable();
            $t->string('file_sha256')->nullable(); $t->binary('file_data')->nullable();
        });
    }

    private function editableAnnouncement(int $files = 1): array
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $project = DB::table('projects')->insertGetId(['created_by' => $owner->id, 'title' => 'Community activity', 'status' => 'csa_cleared']);
        $announcement = Announcement::create(['created_by' => $owner->id, 'project_id' => $project, 'title' => 'Original announcement', 'description' => 'Original message', 'category' => 'General', 'priority' => 'normal', 'status' => 'draft']);
        $announcement->audiences()->create(['audience_key' => 'activity_everyone']);
        for ($i = 0; $i < $files; $i++) {
            $bytes = DocumentFixtures::png();
            $announcement->attachments()->create(['original_name' => 'saved-'.$i.'.png', 'file_path' => 'attachments/saved-'.$announcement->id.'-'.$i.'.png', 'mime_type' => 'image/png', 'size' => strlen($bytes), 'file_data' => $bytes, 'file_sha256' => hash('sha256', $bytes)]);
        }
        return [$owner, $announcement, ['title' => 'Updated announcement', 'description' => 'Updated message', 'category' => 'General', 'priority' => 'normal', 'status' => 'draft', 'project_id' => $project, 'audiences' => ['activity_everyone']]];
    }

    public function test_attachment_edit_preview_and_replacement_archive_old_file_only_when_saved(): void
    {
        [$owner, $announcement, $data] = $this->editableAnnouncement(5);
        $attachment = $announcement->attachments()->first();
        $this->actingAs($owner)->get(route('announcement_center.edit', $announcement))->assertOk()->assertSee('Saved attachments')->assertSee('Preview')->assertSee('Undo removal of saved-0.png');
        $this->assertDatabaseHas('announcement_attachments', ['id' => $attachment->id, 'archived_at' => null]);
        $this->get(route('announcement_center.attachments.preview', [$announcement, $attachment]))->assertOk()->assertContent(DocumentFixtures::png());
        $this->get(route('announcement_center.attachments.download', [$announcement, $attachment]))->assertOk()->assertDownload('saved-0.png')->assertStreamedContent(DocumentFixtures::png());
        $data['remove_attachments'] = [$attachment->id];
        $data['attachments'] = [UploadedFile::fake()->createWithContent('replacement.png', DocumentFixtures::png())];
        $this->put(route('announcement_center.update', $announcement), $data)->assertRedirect(route('announcement_center.manage'))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('announcement_attachments', 6);
        $this->assertSame(5, $announcement->attachments()->visible()->count());
        $this->assertNotNull($attachment->fresh()->archived_at);
        $this->assertSame($owner->id, $attachment->fresh()->archived_by);
        $this->assertSame(DocumentFixtures::png(), $attachment->fresh()->file_data);
        $this->assertDatabaseHas('audit_logs', ['action' => 'announcement_attachment.archived', 'subject_id' => $attachment->id]);
        $this->get(route('announcement_center.attachments.preview', [$announcement, $attachment]))->assertNotFound();
        $this->get(route('announcement_center.edit', $announcement))->assertOk()->assertDontSee('saved-0.png')->assertSee('replacement.png');
        $this->get(route('announcement_center.show', $announcement))->assertOk()->assertDontSee('saved-0.png')->assertSee('replacement.png');
    }

    public function test_attachment_edit_validation_preserves_files_and_pending_removals(): void
    {
        [$owner, $announcement, $data] = $this->editableAnnouncement(5);
        $attachment = $announcement->attachments()->first();
        $url = route('announcement_center.edit', $announcement);
        $update = route('announcement_center.update', $announcement);
        $this->actingAs($owner)->from($url)->put($update, $data + ['attachments' => [UploadedFile::fake()->createWithContent('extra.png', DocumentFixtures::png())]])->assertRedirect($url)->assertSessionHasErrors('attachments');
        $this->assertSame('Original announcement', $announcement->fresh()->title);
        $this->from($url)->put($update, array_replace($data, ['title' => '', 'remove_attachments' => [$attachment->id]]))->assertSessionHasErrors('title')->assertSessionHasInput('remove_attachments', [$attachment->id]);
        $this->get($url)->assertOk()->assertSee('Pending removal')->assertSee('data-remove-existing-input', false);
        $this->assertNull($attachment->fresh()->archived_at);
        $this->assertDatabaseCount('announcement_attachments', 5);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'announcement_attachment.archived']);
    }

    public function test_attachment_edit_rejects_other_owners_and_foreign_or_duplicate_removal_ids(): void
    {
        [$owner, $announcement, $data] = $this->editableAnnouncement();
        [$other, $otherAnnouncement] = $this->editableAnnouncement();
        $file = $announcement->attachments()->first();
        $foreign = $otherAnnouncement->attachments()->first();
        $this->actingAs($other)->put(route('announcement_center.update', $announcement), $data + ['remove_attachments' => [$file->id]])->assertForbidden();
        $this->get(route('announcement_center.attachments.preview', [$announcement, $file]))->assertForbidden();
        $this->actingAs($owner)->get(route('announcement_center.attachments.preview', [$announcement, $foreign]))->assertNotFound();
        $this->put(route('announcement_center.update', $announcement), $data + ['remove_attachments' => [$foreign->id]])->assertSessionHasErrors('remove_attachments.0');
        $this->put(route('announcement_center.update', $announcement), $data + ['remove_attachments' => [$file->id, $file->id]])->assertSessionHasErrors('remove_attachments.0');
        $this->assertSame('Original announcement', $announcement->fresh()->title);
        $this->assertNull($file->fresh()->archived_at);
    }

    public function test_attachment_edit_previews_legacy_docx_without_changing_upload_rules(): void
    {
        [$owner, $announcement] = $this->editableAnnouncement(0);
        $bytes = DocumentFixtures::docx();
        $file = $announcement->attachments()->create(['original_name' => 'legacy.docx', 'file_path' => 'old/legacy.docx', 'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'size' => strlen($bytes), 'file_data' => $bytes]);
        $this->actingAs($owner)->get(route('announcement_center.attachments.preview', [$announcement, $file]))->assertOk()->assertContent($bytes);
    }
}
