<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->string('csa_location')->nullable();
            $table->boolean('csa_overnight_physical')->nullable();
            $table->boolean('csa_has_speaker')->nullable();
            $table->boolean('csa_budget_applicable')->nullable();
        });
        Schema::table('csa_requirements', function (Blueprint $table): void {
            $table->string('location_scope')->default('all');
            $table->string('condition_key')->default('always');
        });

        $items = [
            ['Activity Form 1 — In-campus', 'in_campus', 'always', 'Complete and sign the in-campus form. Signatures must be over printed names; write N/A where applicable. Submit in duplicate at least 5 working days before the activity.'],
            ['Activity Form 1 — Out-campus within the province', 'within_province', 'always', 'Complete and sign the within-province form. Signatures must be over printed names; write N/A where applicable. Submit in duplicate at least 5 working days before the activity, or 20 working days before an educational tour or field trip.'],
            ['Activity Form 1 — Out-campus outside the province', 'outside_province', 'always', 'Complete and sign the outside-province form. Signatures must be over printed names; write N/A where applicable. Submit in duplicate at least 5 working days before the activity, or 20 working days before an educational tour or field trip.'],
            ['Letter of Intent', 'classified', 'always', 'Include the rationale and objectives of the activity.'],
            ['Program of activities or itinerary', 'classified', 'always', null],
            ['Budget Proposal', 'classified', 'budget', 'Required for outside-province activities and when applicable for other activities.'],
            ['Faculty adviser’s Note of Commitment', 'classified', 'always', 'The form is available from CSA.'],
            ['List of participants', 'classified', 'always', null],
            ['Notarized waivers / parent’s consent', 'classified', 'waiver_medical', 'Required for out-campus activities and in-campus activities involving overnight or physical activities.'],
            ['Medical Certificate', 'classified', 'waiver_medical', 'Required for out-campus activities and in-campus activities involving overnight or physical activities.'],
            ['Speaker’s data', 'classified', 'speaker', 'For symposia, lectures, leadership training, seminars and similar activities.'],
        ];
        foreach ($items as [$title, $scope, $condition, $instructions]) {
            if (! DB::table('csa_requirements')->whereNull('project_id')->where('title', $title)->exists()) {
                DB::table('csa_requirements')->insert(['title' => $title, 'location_scope' => $scope, 'condition_key' => $condition, 'instructions' => $instructions, 'is_required' => true, 'is_active' => true, 'review_cycle' => 0, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        $formId = DB::table('templates')->where('source', 'csa')->whereNull('archived_at')
            ->where('original_name', 'CSA-01-00-23_ActivityForm1.pdf')->value('id');
        if ($formId) {
            DB::table('csa_requirements')->whereNull('project_id')->whereNull('template_id')
                ->whereIn('title', ['Activity Form 1 — In-campus', 'Activity Form 1 — Out-campus within the province', 'Activity Form 1 — Out-campus outside the province'])
                ->update(['template_id' => $formId]);
        }
    }

    public function down(): void
    {
        // Preserve checklist records and document history on rollback.
        Schema::table('csa_requirements', function (Blueprint $table): void { $table->dropColumn(['location_scope', 'condition_key']); });
        Schema::table('projects', function (Blueprint $table): void { $table->dropColumn(['csa_location', 'csa_overnight_physical', 'csa_has_speaker', 'csa_budget_applicable']); });
    }
};
