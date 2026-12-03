<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('volunteer_applications', function (Blueprint $table) {
            $table->timestamp('queued_at')->nullable();
            $table->index(['announcement_id', 'status', 'queued_at'], 'volunteer_waitlist_queue_index');
        });

        DB::table('volunteer_applications')->where('status', 'pending')
            ->update(['queued_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        DB::table('volunteer_applications')->where('status', 'waitlisted')->update(['status' => 'pending']);

        Schema::table('volunteer_applications', function (Blueprint $table) {
            $table->dropIndex('volunteer_waitlist_queue_index');
            $table->dropColumn('queued_at');
        });
    }
};
