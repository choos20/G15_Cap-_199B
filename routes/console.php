<?php

use App\Models\CsaRequirement;
use App\Support\CsaUploadLimits;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// If ganahan kag quotes hahaha

Schedule::command('calendar:send-reminders')->everyMinute()->withoutOverlapping();

Artisan::command('csa:upload-diagnostics {--requirement= : Checklist requirement ID, for example 17}', function (CsaUploadLimits $limits) {
    $this->table(['Runtime setting', 'Value'], collect($limits->diagnostics())->map(fn ($value, $key) => [$key, is_bool($value) ? ($value ? 'yes' : 'no') : $value])->values()->all());
    $this->warn('These are CLI settings. The runtime object in csa.upload_rejected or csa.upload_request_rejected logs identifies the actual web settings.');
    $id = $this->option('requirement');
    if ($id !== null) {
        if (! ctype_digit($id) || ! Schema::hasTable('csa_requirements')) {
            $this->error('Use a numeric requirement ID against the database used by the affected site. CSA tables are required.');

            return 1;
        }
        $requirement = CsaRequirement::find($id);
        if (! $requirement) {
            $this->error('No checklist requirement has ID '.$id.' in this database.');

            return 1;
        }
        $this->table(['Field', 'Value'], [
            ['multipart field', 'documents['.$id.']'], ['document title', $requirement->title],
            ['project ID', $requirement->project_id ?? 'standard checklist'], ['review cycle', $requirement->review_cycle ?? 'none'],
            ['required', $requirement->is_required ? 'yes' : 'no'], ['source requirement ID', $requirement->source_requirement_id ?? 'activity-specific'],
        ]);
    }

    return 0;
})->purpose('Inspect CSA upload limits and resolve a document field ID without changing records');
