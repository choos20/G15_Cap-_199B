<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('projects')
            ->where('status', 'csa_cleared')
            ->whereNull('archived_at')
            ->orderBy('id')
            ->chunkById(100, function ($projects): void {
                foreach ($projects as $project) {
                    $alreadyListed = DB::table('announcements')
                        ->where('project_id', $project->id)
                        ->where('category', 'Volunteer recruitment')
                        ->exists();

                    if ($alreadyListed) {
                        continue;
                    }

                    $now = now();
                    DB::table('announcements')->insert([
                        'project_id' => $project->id,
                        'created_by' => $project->created_by,
                        'title' => $project->title,
                        'description' => $project->description === null ? null : Str::limit($project->description, 300),
                        'category' => 'Volunteer recruitment',
                        'status' => 'draft',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            });
    }

    public function down(): void
    {
        // Keep generated drafts because organizations may have already started
        // completing them as activity records.
    }
};
