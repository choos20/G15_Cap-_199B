<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\AnnouncementAttachment;
use App\Models\User;
use App\Services\AnnouncementArchiveService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AnnouncementArchiveServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('announcements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('created_by');
            $table->string('title');
            $table->string('status');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->unsignedBigInteger('archived_by')->nullable();
            $table->timestamp('restored_at')->nullable();
            $table->unsignedBigInteger('restored_by')->nullable();
            $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable();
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
        Schema::create('announcement_attachments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('announcement_id');
            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->timestamp('archived_at')->nullable();
            $table->unsignedBigInteger('archived_by')->nullable();
            $table->timestamp('restored_at')->nullable();
            $table->unsignedBigInteger('restored_by')->nullable();
            $table->timestamps();
        });
    }

    public function test_archive_and_restore_preserve_record_and_write_audit_entries(): void
    {
        $owner = new User();
        $owner->forceFill(['id' => 7, 'name' => 'Owner', 'role' => 'student_org']);
        $announcement = Announcement::create([
            'created_by' => 7, 'title' => 'Historical activity', 'status' => 'published', 'published_at' => now(),
        ]);
        $service = app(AnnouncementArchiveService::class);

        $service->change($announcement, $owner, true);
        $this->assertNotNull($announcement->fresh()->archived_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'announcement.archived', 'actor_id' => 7]);

        $service->change($announcement, $owner, false);
        $restored = $announcement->fresh();
        $this->assertNull($restored->archived_at);
        $this->assertSame('draft', $restored->status);
        $this->assertNull($restored->published_at);
        $this->assertSame('Historical activity', $restored->title);
        $this->assertDatabaseHas('audit_logs', ['action' => 'announcement.restored', 'actor_id' => 7]);
    }

    public function test_another_owner_cannot_archive(): void
    {
        $announcement = Announcement::create(['created_by' => 7, 'title' => 'Private', 'status' => 'published']);
        $other = new User();
        $other->forceFill(['id' => 8, 'name' => 'Other', 'role' => 'student_org']);
        try {
            app(AnnouncementArchiveService::class)->change($announcement, $other, true);
            $this->fail('An unrelated organization was allowed to archive this announcement.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        $this->assertNull($announcement->fresh()->archived_at);
        $this->assertSame(0, DB::table('audit_logs')->count());
    }

    public function test_attachment_archive_and_restore_preserve_file_metadata(): void
    {
        $owner = new User();
        $owner->forceFill(['id' => 7, 'name' => 'Owner', 'role' => 'student_org']);
        $announcement = Announcement::create(['created_by' => 7, 'title' => 'Activity', 'status' => 'published']);
        $attachment = AnnouncementAttachment::create([
            'announcement_id' => $announcement->id, 'original_name' => 'notes.pdf',
            'file_path' => 'announcement_attachments/notes.pdf', 'mime_type' => 'application/pdf', 'size' => 12,
        ]);
        $service = app(AnnouncementArchiveService::class);
        $service->change($announcement, $owner, true, $attachment);
        $this->assertNotNull($attachment->fresh()->archived_at);
        $service->change($announcement, $owner, false, $attachment);
        $this->assertNull($attachment->fresh()->archived_at);
        $this->assertDatabaseHas('announcement_attachments', ['id' => $attachment->id, 'file_path' => 'announcement_attachments/notes.pdf']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'announcement_attachment.restored', 'actor_id' => 7]);
    }

    public function test_archive_is_rolled_back_if_audit_cannot_be_written(): void
    {
        $owner = new User();
        $owner->forceFill(['id' => 7, 'name' => 'Owner', 'role' => 'student_org']);
        $announcement = Announcement::create(['created_by' => 7, 'title' => 'Activity', 'status' => 'published']);
        Schema::drop('audit_logs');
        try {
            app(AnnouncementArchiveService::class)->change($announcement, $owner, true);
            $this->fail('Archiving succeeded without an audit entry.');
        } catch (\Illuminate\Database\QueryException $exception) {
            $this->assertNull($announcement->fresh()->archived_at);
        }
    }
}
