<?php

use App\Models\Announcement;
use App\Models\Project;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

// Fixtures are rendered from a disposable SQLite database, never live records.
foreach (['APP_CONFIG_CACHE' => sys_get_temp_dir().'/participant-config-'.bin2hex(random_bytes(8)).'.php', 'APP_ENV' => 'testing', 'APP_URL' => 'http://127.0.0.1:8021', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'MAIL_MAILER' => 'array'] as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $_SERVER[$key] = $value;
}
require dirname(__DIR__, 2).'/vendor/autoload.php';

class ParticipantBrowserFixture extends TestCase
{
    use RefreshDatabase;

    public function generate(string $directory): void
    {
        $this->setUp();
        URL::forceRootUrl('http://127.0.0.1:8021');
        $participant = User::factory()->create(['role' => 'participant', 'username' => 'fixture-participant', 'must_change_password' => false]);
        $organizer = User::factory()->create(['role' => 'student_org', 'username' => 'fixture-organizer', 'organization_name' => 'Community Learning Organization']);
        $project = Project::create(['title' => 'Community project', 'created_by' => $organizer->id, 'status' => 'csa_cleared']);
        $activity = Announcement::create([
            'project_id' => $project->id, 'created_by' => $organizer->id,
            'title' => 'Community learning and volunteer outreach activity', 'description' => 'Help volunteers deliver learning materials to local communities.',
            'category' => 'Volunteer recruitment', 'status' => 'published', 'slots_needed' => 10,
            'published_at' => now(), 'event_date' => now()->addWeek(), 'application_deadline' => now()->addDays(3),
            'event_location' => 'Community Learning Center',
        ]);
        $this->actingAs($participant)->post(route('participant.activities.save', $activity))->assertRedirect();
        VolunteerApplication::create(['announcement_id' => $activity->id, 'user_id' => $participant->id, 'status' => 'pending', 'queued_at' => now()]);
        $pages = ['browse' => route('participant.activities'), 'saved' => route('participant.saved'), 'detail' => route('participant.activities.show', $activity), 'applications' => route('participant.applications')];
        if (! is_dir($directory)) mkdir($directory, 0700, true);
        foreach ($pages as $name => $url) {
            file_put_contents($directory.'/'.$name.'.html', $this->get($url)->assertOk()->getContent());
        }
        $this->app['db']->disconnect();
        echo 'Rendered participant fixtures with isolated records.'.PHP_EOL;
    }
}

(new ParticipantBrowserFixture('run'))->generate($argv[1] ?? sys_get_temp_dir().'/projectlink-participant');
