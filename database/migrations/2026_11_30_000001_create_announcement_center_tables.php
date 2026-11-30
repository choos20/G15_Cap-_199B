<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('announcements') && ! Schema::hasColumn('announcements', 'priority')) {
            Schema::table('announcements', function (Blueprint $table): void {
                $table->string('priority', 20)->default('normal')->after('status')->index();
            });
        }

        if (! Schema::hasTable('announcement_audiences')) {
            Schema::create('announcement_audiences', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('announcement_id')->constrained('announcements')->cascadeOnDelete();
                $table->string('audience_key', 80);
                $table->unsignedBigInteger('target_id')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['announcement_id', 'audience_key']);
                $table->index(['audience_key', 'target_id']);
            });
        }

        if (! Schema::hasTable('announcement_recipients')) {
            Schema::create('announcement_recipients', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('announcement_id')->constrained('announcements')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->unique(['announcement_id', 'user_id']);
                $table->index(['user_id', 'read_at']);
            });
        }

        $this->backfillAudienceDefinitions();
        $this->backfillPublishedRecipients();
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_recipients');
        Schema::dropIfExists('announcement_audiences');

        if (Schema::hasTable('announcements') && Schema::hasColumn('announcements', 'priority')) {
            Schema::table('announcements', function (Blueprint $table): void {
                $table->dropColumn('priority');
            });
        }
    }

    private function backfillAudienceDefinitions(): void
    {
        if (! Schema::hasTable('announcements') || ! Schema::hasTable('announcement_audiences')) {
            return;
        }

        DB::table('announcements')
            ->select(['id', 'project_id'])
            ->orderBy('id')
            ->chunkById(200, function ($announcements): void {
                foreach ($announcements as $announcement) {
                    if (DB::table('announcement_audiences')
                        ->where('announcement_id', $announcement->id)
                        ->exists()) {
                        continue;
                    }

                    DB::table('announcement_audiences')->insert([
                        'announcement_id' => $announcement->id,
                        'audience_key' => $announcement->project_id === null
                            ? 'everyone'
                            : 'activity_everyone',
                        'target_id' => $announcement->project_id,
                        'metadata' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    private function backfillPublishedRecipients(): void
    {
        if (! Schema::hasTable('announcements')
            || ! Schema::hasTable('announcement_audiences')
            || ! Schema::hasTable('announcement_recipients')
            || ! Schema::hasTable('users')) {
            return;
        }

        DB::table('announcements')
            ->where('status', 'published')
            ->when(Schema::hasColumn('announcements', 'archived_at'), fn ($query) => $query->whereNull('archived_at'))
            ->select(['id', 'project_id'])
            ->orderBy('id')
            ->chunkById(100, function ($announcements): void {
                foreach ($announcements as $announcement) {
                    $audienceKey = DB::table('announcement_audiences')
                        ->where('announcement_id', $announcement->id)
                        ->value('audience_key');

                    if ($audienceKey === 'everyone') {
                        $userIds = DB::table('users')->pluck('id');
                    } elseif ($audienceKey === 'activity_everyone' && $announcement->project_id !== null) {
                        // Legacy activity announcements were visible to the
                        // participant activity feed before audience rows
                        // existed. Seed participant recipients for those rows
                        // so the central center preserves that behavior while
                        // newly-created activity audiences remain activity-
                        // scoped through AnnouncementCenterService.
                        $userIds = DB::table('users')
                            ->where('role', 'participant')
                            ->pluck('id');

                        if (Schema::hasTable('projects')) {
                            $creatorId = DB::table('projects')
                                ->where('id', $announcement->project_id)
                                ->value('created_by');
                            $userIds->push($creatorId);
                        }

                        if (Schema::hasTable('project_participant_enrollments')) {
                            $userIds = $userIds->merge(DB::table('project_participant_enrollments')
                                ->where('project_id', $announcement->project_id)
                                ->whereNotNull('user_id')
                                ->pluck('user_id'));
                        }

                        if (Schema::hasTable('volunteer_applications')) {
                            $userIds = $userIds->merge(DB::table('volunteer_applications')
                                ->where('announcement_id', $announcement->id)
                                ->where('status', '<>', 'declined')
                                ->pluck('user_id'));
                        }
                    } else {
                        $userIds = collect();
                    }

                    $rows = $userIds
                        ->filter()
                        ->map(fn ($userId) => [
                            'announcement_id' => $announcement->id,
                            'user_id' => $userId,
                            'read_at' => null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ])
                        ->unique(fn (array $row) => $row['announcement_id'].'-'.$row['user_id'])
                        ->values()
                        ->all();

                    if ($rows !== []) {
                        DB::table('announcement_recipients')->insertOrIgnore($rows);
                    }
                }
            });
    }
};
