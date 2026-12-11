<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('evaluation_responses', function (Blueprint $t) {
            $t->timestamp('removed_at')->nullable()->index();
            $t->foreignId('removed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('removal_reason', 500)->nullable();
            $t->unsignedInteger('removed_form_number')->nullable();
        });
        Schema::table('evaluation_history', fn (Blueprint $t) => $t->json('context')->nullable());
        // Older saves could leave the optional form number empty. Establish
        // a stable, consecutive order before exposing reorder controls.
        $groups = DB::table('evaluation_responses')->select('evaluation_id', 'respondent_type')->distinct()->get();
        foreach ($groups as $group) {
            $query = DB::table('evaluation_responses')->where('evaluation_id', $group->evaluation_id)->where('respondent_type', $group->respondent_type);
            $ids = (clone $query)->orderByRaw('CASE WHEN form_number IS NULL THEN 1 ELSE 0 END')->orderBy('form_number')->orderBy('id')->pluck('id');
            (clone $query)->update(['form_number' => null]);
            foreach ($ids as $index => $id) { DB::table('evaluation_responses')->where('id', $id)->update(['form_number' => $index + 1]); }
        }
    }

    public function down(): void
    {
        Schema::table('evaluation_history', fn (Blueprint $t) => $t->dropColumn('context'));
        Schema::table('evaluation_responses', function (Blueprint $t) {
            $t->dropConstrainedForeignId('removed_by');
            $t->dropColumn(['removed_at', 'removal_reason', 'removed_form_number']);
        });
    }
};
