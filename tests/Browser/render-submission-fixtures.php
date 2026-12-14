<?php

use App\Models\CsaRequirement;
use App\Models\ProjectAttachment;
use App\Models\User;
use App\Services\CsaComplianceService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Tests\Feature\ProposalTrackingTest;

// Browser fixtures always use disposable SQLite data, never application records.
foreach (['APP_CONFIG_CACHE' => sys_get_temp_dir().'/confirmation-config-'.bin2hex(random_bytes(8)).'.php', 'APP_ENV' => 'testing', 'APP_URL' => 'http://127.0.0.1:8000', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'MAIL_MAILER' => 'array'] as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $_SERVER[$key] = $value;
}
require dirname(__DIR__, 2).'/vendor/autoload.php';

class SubmissionConfirmationFixture extends ProposalTrackingTest
{
    public function generate(string $directory): void
    {
        $this->setUp();
        $this->withoutExceptionHandling();
        URL::forceRootUrl('http://127.0.0.1:8000');
        $fixtures = [];
        Route::middleware('web')->get('/__confirmation-fixture', fn () => Blade::render(<<<'BLADE'
            @extends('layouts.admin')
            @section('title', 'Submission confirmation verification')
            @section('content')
            <form id="confirmation-test-form" method="post" action="/__submission-confirmation/commit"
                  data-confirm-navigation data-confirm-title="Leave this page?" data-confirm-body="Unsaved changes will be lost.">
                @csrf <label>Title <input name="title" required value="Original"></label>
                <button type="submit" name="action" value="save">Save draft</button>
                <button type="submit" name="action" value="submit">Submit request</button>
                <button type="submit" name="action" value="return" data-confirm data-confirm-title="Return for revision?" data-confirm-body="The initiator will need to revise this proposal." data-confirm-ok="Confirm return">Return</button>
            </form>
            <a id="confirmation-test-leave" href="/__submission-confirmation/leave">Leave page</a>
            <form id="confirmation-test-filter" method="get" action="/__submission-confirmation/commit"><input name="search" value="calendar"><button type="submit">Search</button></form>
            <form id="confirmation-test-read" method="post" action="/__submission-confirmation/commit" data-confirm-skip>@csrf<button type="submit">Mark as read</button></form>
            <button type="button" id="confirmation-test-open-existing" onclick="document.getElementById('confirmation-test-existing').showModal()">Open archive confirmation</button>
            <dialog id="confirmation-test-existing"><form id="confirmation-test-handled" method="post" action="/__submission-confirmation/commit" data-confirm-handled>@csrf<label>Reason <input name="reason" required></label><button type="submit" name="action" value="archive">Archive</button></form></dialog>
            @endsection
            BLADE));

        $roles = ['student_org', 'college_department', 'participant', 'celp_secretary', 'coordinator', 'celp_head', 'csa_director'];
        foreach ($roles as $role) {
            $users[$role] = User::factory()->create(['role' => $role]);
            $fixtures['roles'][$role] = $this->actingAs($users[$role])->get('/__confirmation-fixture')->assertOk()->getContent();
        }
        $owner = $users['student_org'];
        $fixtures['proposal'] = $this->actingAs($owner)->get(route('projects.create'))->assertOk()->getContent();
        $returned = $this->project($owner, 'returned_by_secretary', 'Proposal to correct');
        $data = '%PDF-1.4 fixture';
        ProjectAttachment::create(['project_id' => $returned->id, 'file_name' => 'proposal.pdf', 'file_path' => 'fixtures/proposal.pdf', 'file_data' => $data, 'file_mime' => 'application/pdf', 'file_size' => strlen($data)]);
        $fixtures['edit'] = $this->actingAs($owner)->get(route('projects.edit', $returned))->assertOk()->getContent();
        foreach (['celp_secretary' => 'submitted', 'coordinator' => 'endorsed_by_secretary', 'celp_head' => 'endorsed_by_coordinator'] as $role => $status) {
            $project = $this->project($owner, $status, 'Review '.$role);
            $fixtures['reviews'][$role] = $this->actingAs($users[$role])->get(route('projects.show_review', $project))->assertOk()->getContent();
        }
        $project = $this->project($owner, 'approved', 'Compliance activity');
        CsaRequirement::create(['title' => 'Required letter', 'is_required' => true, 'is_active' => true, 'sort_order' => 1]);
        app(CsaComplianceService::class)->openCycle($project);
        $fixtures['compliance'] = $this->actingAs($owner)->get(route('projects.csa_compliance.show', $project))->assertOk()->getContent();
        $fixtures['account'] = $this->actingAs($users['csa_director'])->get(route('users.create'))->assertOk()->getContent();
        $fixtures['profile'] = $this->actingAs($users['celp_head'])->get(route('users.edit', $owner))->assertOk()->getContent();
        Route::middleware('web')->get('/__confirmation-calendar', fn () => view('calendar.index', ['today' => '2026-12-06', 'themePreference' => null]));
        $fixtures['calendar'] = $this->actingAs($owner)->get('/__confirmation-calendar')->assertOk()->getContent();
        Route::middleware('web')->get('/__confirmation-scan', fn () => view('attendance.scan', [
            'session' => (object) ['project' => $project, 'status' => 'open', 'radius_meters' => 100, 'closes_at' => now()->addDay(), 'qr_token' => 'fixture-token'],
            'canCheckIn' => true, 'canCheckOut' => false, 'scanChallenge' => 'fixture-challenge', 'attendanceRecord' => null,
        ]));
        $fixtures['attendance'] = $this->actingAs($users['participant'])->get('/__confirmation-scan')->assertOk()->getContent();
        $fixtures['scanner'] = $this->actingAs($users['participant'])->get(route('participant.scanner'))->assertOk()->getContent();
        if (! is_dir($directory)) mkdir($directory, 0700, true);
        file_put_contents($directory.'/submission-fixtures.json', json_encode($fixtures, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        $this->app['db']->disconnect();
        echo 'Rendered submission fixtures with isolated records for all seven roles.'.PHP_EOL;
    }
}

(new SubmissionConfirmationFixture('test_review_queues_keep_six_columns_real_workflow_statuses_and_proposal_specific_actions'))
    ->generate($argv[1] ?? sys_get_temp_dir().'/projectlink-confirmation');
