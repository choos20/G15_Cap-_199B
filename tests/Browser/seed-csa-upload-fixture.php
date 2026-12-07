<?php

// Run with PHP and a NEW disposable directory. No application records are used.
use App\Models\CsaRequirement;
use App\Models\User;
use App\Services\CsaComplianceService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\ProposalTrackingTest;

$directory = $argv[1] ?? '';
if (! $directory || file_exists($directory.'/database.sqlite')) {
    throw new RuntimeException('Supply a new disposable fixture directory.');
}
if (! is_dir($directory)) {
    mkdir($directory, 0700, true);
}
touch($directory.'/database.sqlite');
mkdir($directory.'/sessions', 0700, true);
mkdir($directory.'/php-tmp', 0700, true);
foreach (['APP_CONFIG_CACHE' => $directory.'/no-config.php', 'APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $directory.'/database.sqlite', 'DB_URL' => '', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'MAIL_MAILER' => 'array', 'QUEUE_CONNECTION' => 'sync'] as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $_SERVER[$key] = $value;
}
require dirname(__DIR__, 2).'/vendor/autoload.php';

class CsaUploadFixture extends ProposalTrackingTest
{
    public function generate(string $directory): void
    {
        $this->setUp();
        config(['filesystems.disks.local.root' => $directory.'/uploads']);
        Storage::forgetDisk('local');
        $owner = User::factory()->create(['role' => 'student_org', 'organization_name' => 'Fixture organization']);
        $director = User::factory()->create(['role' => 'csa_director']);
        $project = $this->project($owner, 'approved', 'Isolated CSA upload verification');
        $service = app(CsaComplianceService::class);
        $submission = $service->openCycle($project);
        foreach (range(17, 46) as $id) {
            $requirement = new CsaRequirement([
                'project_id' => $project->id, 'review_cycle' => $project->fresh()->csa_review_cycle ?? 0,
                'title' => match ($id) {
                    17 => 'Fixture attendance list', 18 => 'Fixture program of activities', 19 => 'Fixture medical certificate', default => 'Fixture optional document '.$id
                },
                'is_required' => $id <= 19, 'is_active' => true, 'sort_order' => $id,
            ]);
            $requirement->id = $id;
            $requirement->save();
        }
        $path = $directory.'/original.pdf';
        file_put_contents($path, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");
        DB::transaction(fn () => $service->save($project, $owner, $submission->edit_token,
            [17 => new UploadedFile($path, 'original.pdf', 'application/pdf', null, true)], false));
        file_put_contents($directory.'/fixture.json', json_encode([
            'project_id' => $project->id, 'owner_id' => $owner->id, 'director_id' => $director->id,
        ], JSON_THROW_ON_ERROR));
        $this->app['db']->disconnect();
        echo "Seeded isolated HTTP upload fixture. Requirement 17 is synthetic, not the user's record.\n";
    }
}

(new CsaUploadFixture('test_review_queues_keep_six_columns_real_workflow_statuses_and_proposal_specific_actions'))->generate($directory);
