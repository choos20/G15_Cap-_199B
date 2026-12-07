<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_stage_assignments', function (Blueprint $table): void {
            $table->id();
            $table->string('stage')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamps();
        });

        $now = now();
        foreach (['celp_secretary', 'coordinator', 'celp_head', 'csa_director'] as $stage) {
            $userId = DB::table('users')->where('role', $stage)->where('is_active', true)->orderBy('id')->value('id');
            DB::table('workflow_stage_assignments')->insert([
                'stage' => $stage,
                'user_id' => $userId,
                'assigned_at' => $userId ? $now : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_stage_assignments');
    }
};
