<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        $normalize = static function (string $title): string {
            $ascii = Str::ascii(Str::lower($title));

            return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $ascii));
        };

        $canonical = [
            'letter of intent' => ['location_scope' => 'classified', 'condition_key' => 'always'],
            'program of activities or itinerary' => ['location_scope' => 'classified', 'condition_key' => 'always'],
            'budget proposal' => ['location_scope' => 'classified', 'condition_key' => 'budget'],
            'faculty adviser s note of commitment' => ['location_scope' => 'classified', 'condition_key' => 'always'],
            'list of participants' => ['location_scope' => 'classified', 'condition_key' => 'always'],
            'notarized waivers parent s consent' => ['location_scope' => 'classified', 'condition_key' => 'waiver_medical'],
            'medical certificate' => ['location_scope' => 'classified', 'condition_key' => 'waiver_medical'],
            'speaker s data' => ['location_scope' => 'classified', 'condition_key' => 'speaker'],
        ];

        $standards = DB::table('csa_requirements')->whereNull('project_id')->orderBy('id')->get(['id', 'title', 'is_active']);
        $keptCanonical = [];

        foreach ($standards as $standard) {
            $title = $normalize($standard->title);

            if (isset($canonical[$title])) {
                if (isset($keptCanonical[$title])) {
                    DB::table('csa_requirements')->where('id', $standard->id)->update(['is_active' => false, 'updated_at' => now()]);
                    continue;
                }

                $keptCanonical[$title] = true;
                DB::table('csa_requirements')->where('id', $standard->id)->update($canonical[$title] + [
                    'is_required' => true,
                    'is_active' => true,
                    'updated_at' => now(),
                ]);
                continue;
            }

            $duplicate = str_contains($title, 'letter of intent')
                || (str_contains($title, 'program') && (str_contains($title, 'itinerary') || str_contains($title, 'itenary')))
                || str_contains($title, 'budget proposal')
                || (str_contains($title, 'faculty') && str_contains($title, 'commitment'))
                || (str_contains($title, 'notarized waiver') || (str_contains($title, 'parent') && str_contains($title, 'consent')))
                || (str_contains($title, 'medical') && str_contains($title, 'certif'))
                || (str_contains($title, 'speaker') && str_contains($title, 'data'));

            if ($duplicate && $standard->is_active) {
                DB::table('csa_requirements')->where('id', $standard->id)->update(['is_active' => false, 'updated_at' => now()]);
            }
        }

        // The vaccination item is unique and remains optional, but applies only to in-campus activities.
        DB::table('csa_requirements')->whereNull('project_id')
            ->whereRaw("LOWER(title) LIKE '%vaccination%'")
            ->whereRaw("LOWER(title) LIKE '%rtpcr%'")
            ->update(['location_scope' => 'in_campus', 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Keep standards in their corrected state on rollback; inactive entries remain restorable in the checklist UI.
    }
};
