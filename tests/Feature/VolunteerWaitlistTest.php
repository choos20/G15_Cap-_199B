<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\VolunteerApplication;
use App\Models\VolunteerApplicationAttachment;
use App\Notifications\ProjectStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DocumentFixtures;
use Tests\Support\ParticipantOpportunityFixtures;
use Tests\TestCase;

class VolunteerWaitlistTest extends TestCase
{
    use ParticipantOpportunityFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->startOfSecond());
        Storage::fake('local');
        Notification::fake();
    }

    public function test_filling_capacity_waitlists_pending_applicants_and_keeps_manual_declines(): void
    {
        $owner = $this->account('student_org');
        $activity = $this->opportunity($owner);
        $selected = $this->application($activity);
        $waiting = $this->application($activity, attributes: ['queued_at' => now()->subHour()]);
        $declined = $this->application($activity, 'declined');

        $this->actingAs($owner)->post(route('student_org.volunteers.approve', $selected))
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('approved', $selected->fresh()->status);
        $this->assertSame('waitlisted', $waiting->fresh()->status);
        $this->assertTrue($waiting->fresh()->queued_at->equalTo(now()->subHour()));
        $this->assertNull($waiting->fresh()->decided_at);
        $this->assertSame('declined', $declined->fresh()->status);
        Notification::assertSentTo($waiting->applicant, ProjectStatusChanged::class,
            fn ($notification, $channels) => $notification->title === 'You are on the volunteer waitlist' && in_array('database', $channels));
        $this->get(route('student_org.volunteers'))->assertOk()->assertSee('1 waitlisted');
        $this->get(route('student_org.volunteers.show', $activity))->assertOk()->assertSee('Next in queue');
    }

    public function test_full_activities_accept_documented_waitlist_applications_without_duplicate_entries(): void
    {
        $owner = $this->account('student_org');
        $activity = $this->opportunity($owner);
        $this->application($activity, 'approved');
        $participant = $this->account();

        $this->actingAs($participant)->get(route('participant.activities.show', $activity))
            ->assertOk()->assertSee('Join waitlist');
        $this->post(route('participant.activities.apply', $activity))->assertSessionHasErrors('documents');
        $this->post(route('participant.activities.apply', $activity), $this->documents())
            ->assertRedirect(route('participant.activities.show', $activity))->assertSessionHasNoErrors();

        $waiting = VolunteerApplication::where('user_id', $participant->id)->firstOrFail();
        $this->assertSame('waitlisted', $waiting->status);
        $this->assertNotNull($waiting->queued_at);
        $this->assertSame(1, $waiting->attachments()->count());
        $this->post(route('participant.activities.apply', $activity), $this->documents())->assertSessionHasErrors('apply');
        $this->assertSame(1, VolunteerApplication::where('user_id', $participant->id)->count());
        $this->assertSame(1, $waiting->attachments()->count());
        $this->get(route('participant.applications'))->assertOk()->assertSee('Waitlisted')->assertSee('Leave waitlist');
        $this->get(route('participant.activities', ['status' => 'waitlist']))->assertOk()->assertSee($activity->title);
    }

    public function test_withdrawal_notifies_the_organizer_and_requires_explicit_approval_of_the_next_person(): void
    {
        $owner = $this->account('college_department');
        $activity = $this->opportunity($owner);
        $approved = $this->application($activity, 'approved');
        $first = $this->application($activity, 'waitlisted', attributes: ['queued_at' => now()->subHour()]);
        $second = $this->application($activity, 'waitlisted');

        $this->actingAs($approved->applicant)->post(route('participant.applications.withdraw', $approved))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('waitlisted', $first->fresh()->status);
        Notification::assertSentTo($owner, ProjectStatusChanged::class,
            fn ($notification) => $notification->title === 'Volunteer slot available' && str_contains($notification->body, $first->applicant->name));

        $this->actingAs($owner)->post(route('student_org.volunteers.approve', $second))->assertSessionHasErrors('approve');
        $this->post(route('student_org.volunteers.approve', $first))->assertSessionHasNoErrors();
        $this->post(route('student_org.volunteers.approve', $second))->assertSessionHasErrors('approve');
        $this->assertSame('approved', $first->fresh()->status);
        $this->assertSame('waitlisted', $second->fresh()->status);
        $this->assertSame(1, $activity->applications()->where('status', 'approved')->count());
    }

    public function test_declining_the_queue_head_allows_the_next_applicant_to_be_reviewed(): void
    {
        $owner = $this->account('student_org');
        $activity = $this->opportunity($owner);
        $first = $this->application($activity, 'waitlisted', attributes: ['queued_at' => now()->subHour()]);
        $second = $this->application($activity, 'waitlisted');
        $pending = $this->application($activity);
        $outsider = $this->account('student_org');

        $this->actingAs($outsider)->post(route('student_org.volunteers.approve', $first))->assertForbidden();
        $this->post(route('student_org.volunteers.decline', $first))->assertForbidden();
        $this->actingAs($first->applicant)->post(route('student_org.volunteers.approve', $first))->assertForbidden();
        $this->actingAs($owner)->post(route('student_org.volunteers.approve', $pending))->assertSessionHasErrors('approve');
        $this->post(route('student_org.volunteers.decline', $first))->assertSessionHasNoErrors();
        $this->post(route('student_org.volunteers.approve', $second))->assertSessionHasNoErrors();
        $this->assertSame('declined', $first->fresh()->status);
        $this->assertSame('approved', $second->fresh()->status);
        $this->assertSame('waitlisted', $pending->fresh()->status);
    }

    public function test_leaving_and_rejoining_the_waitlist_moves_the_applicant_to_the_end(): void
    {
        $activity = $this->opportunity($this->account('student_org'));
        $this->application($activity, 'approved');
        $first = $this->application($activity, 'waitlisted', attributes: ['queued_at' => now()->subHours(2)]);
        $second = $this->application($activity, 'waitlisted', attributes: ['queued_at' => now()->subHour()]);

        $this->actingAs($second->applicant)->post(route('participant.applications.withdraw', $first))->assertForbidden();
        $this->actingAs($first->applicant)->post(route('participant.applications.withdraw', $first))->assertSessionHasNoErrors();
        $this->post(route('participant.activities.apply', $activity), $this->documents())->assertSessionHasNoErrors();

        $this->assertSame([$second->id, $first->id], $activity->applications()->where('status', 'waitlisted')->inQueueOrder()->pluck('id')->all());
        $this->assertTrue($first->fresh()->queued_at->equalTo(now()));
    }

    public function test_new_applicants_join_the_queue_when_an_existing_waitlist_has_an_open_slot(): void
    {
        $activity = $this->opportunity($this->account('student_org'));
        $first = $this->application($activity, 'waitlisted', attributes: ['queued_at' => now()->subHour()]);
        $newcomer = $this->account();
        $this->actingAs($newcomer)->get(route('participant.activities.show', $activity))->assertOk()->assertSee('Join waitlist');
        $this->get(route('participant.activities', ['status' => 'waitlist']))->assertOk()
            ->assertViewHas('opportunities', fn ($items) => $items->pluck('id')->contains($activity->id));
        $this->post(route('participant.activities.apply', $activity), $this->documents())->assertSessionHasNoErrors();
        $this->assertSame('waitlisted', VolunteerApplication::where('user_id', $newcomer->id)->firstOrFail()->status);
        $this->assertSame($first->id, $activity->applications()->where('status', 'waitlisted')->inQueueOrder()->first()->id);
    }

    public function test_expired_deadlines_and_manila_start_times_block_joining_and_promotion(): void
    {
        $owner = $this->account('student_org');
        $participant = $this->account();
        $activity = $this->opportunity($owner, ['application_deadline' => now()->subSecond()]);
        $waiting = $this->application($activity, 'waitlisted');
        $this->actingAs($participant)->post(route('participant.activities.apply', $activity), $this->documents())->assertSessionHasErrors('apply');
        $this->actingAs($owner)->post(route('student_org.volunteers.approve', $waiting))->assertSessionHasErrors('approve');

        $activity->update([
            'application_deadline' => now()->addDay(),
            'event_date' => now('Asia/Manila')->format('Y-m-d H:i:s'),
        ]);
        $this->actingAs($participant)->post(route('participant.activities.apply', $activity), $this->documents())->assertSessionHasErrors('apply');
        $this->actingAs($owner)->post(route('student_org.volunteers.approve', $waiting))->assertSessionHasErrors('approve');
        $this->assertSame('waitlisted', $waiting->fresh()->status);
        $this->assertDatabaseMissing('volunteer_applications', ['user_id' => $participant->id]);
    }

    public function test_unpublished_archived_and_unapproved_activities_cannot_enroll_waitlisted_applicants(): void
    {
        $owner = $this->account('student_org');
        $activity = $this->opportunity($owner);
        $waiting = $this->application($activity, 'waitlisted');
        foreach ([['status' => 'draft'], ['status' => 'published', 'archived_at' => now()]] as $attributes) {
            $activity->forceFill($attributes)->save();
            $this->actingAs($owner)->post(route('student_org.volunteers.approve', $waiting))->assertSessionHasErrors('approve');
            $this->actingAs($waiting->applicant)->post(route('participant.activities.apply', $activity), $this->documents())->assertNotFound();
        }
        $activity->forceFill(['status' => 'published', 'archived_at' => null])->save();
        $activity->project->update(['status' => 'pending']);
        $this->actingAs($owner)->post(route('student_org.volunteers.approve', $waiting))->assertSessionHasErrors('approve');
        $this->assertSame('waitlisted', $waiting->fresh()->status);
    }

    public static function closedRecruitmentCases(): array
    {
        $cases = [];
        foreach (['student_org', 'college_department'] as $role) {
            foreach (['started', 'past', 'deadline', 'archived', 'draft', 'unapproved'] as $reason) {
                $cases[$role.' '.$reason] = [$role, $reason];
            }
        }

        return $cases;
    }

    #[DataProvider('closedRecruitmentCases')]
    public function test_closed_recruitment_is_read_only_and_rejects_decision_requests(string $role, string $reason): void
    {
        $owner = $this->account($role);
        $activity = $this->opportunity($owner, ['slots_needed' => 3]);
        match ($reason) {
            'started' => $activity->update(['event_date' => now('Asia/Manila')->format('Y-m-d H:i:s')]),
            'past' => $activity->update(['event_date' => now('Asia/Manila')->subDay()->format('Y-m-d H:i:s')]),
            'deadline' => $activity->update(['application_deadline' => now()->subSecond()]),
            'archived' => $activity->forceFill(['archived_at' => now()])->save(),
            'draft' => $activity->update(['status' => 'draft']),
            'unapproved' => $activity->project->update(['status' => 'submitted']),
        };
        $pending = $this->application($activity);
        $waiting = $this->application($activity, 'waitlisted');
        $approved = $this->application($activity, 'approved');
        $original = collect([$pending, $waiting, $approved])->mapWithKeys(fn ($application) => [$application->id => $application->fresh()->getAttributes()]);

        $list = $this->actingAs($owner)->get(route('student_org.volunteers'))->assertOk()
            ->assertSee('Recruitment closed')->assertSee('View applicants')->assertDontSee('Review applicants')
            ->assertSee('3 total slots')->assertDontSee('slots remaining');
        $startsAt = $activity->fresh()->eventStartsAt();
        $list->assertSee($startsAt->format('M j, Y · g:i A').' PHT');
        $this->get(route('student_org.volunteers.show', $activity))->assertOk()
            ->assertSee('Recruitment closed — applications are read-only.')
            ->assertSee($pending->applicant->name)->assertSee($waiting->applicant->name)
            ->assertSee($approved->applicant->name)->assertDontSee('Next in queue')
            ->assertDontSee('action="'.route('student_org.volunteers.approve', $pending).'"', false)
            ->assertDontSee('action="'.route('student_org.volunteers.decline', $pending).'"', false)
            ->assertDontSee('action="'.route('student_org.volunteers.approve', $waiting).'"', false)
            ->assertDontSee('action="'.route('student_org.volunteers.decline', $waiting).'"', false);

        foreach ([$pending, $waiting] as $application) {
            foreach (['approve', 'decline'] as $decision) {
                $this->post(route('student_org.volunteers.'.$decision, $application))
                    ->assertRedirect()->assertSessionHasErrors([$decision => 'Recruitment is closed. Applicant records are read-only.']);
            }
        }
        foreach ([$pending, $waiting, $approved] as $application) {
            $this->assertSame($original[$application->id], $application->fresh()->getAttributes());
        }
        Notification::assertNothingSent();
    }

    public static function initiatorRoles(): array
    {
        return ['student organization' => ['student_org'], 'college department' => ['college_department']];
    }

    #[DataProvider('initiatorRoles')]
    public function test_a_page_opened_before_the_activity_starts_cannot_submit_a_late_decision(string $role): void
    {
        $owner = $this->account($role);
        $startsAt = now('Asia/Manila')->addMinute();
        $activity = $this->opportunity($owner, ['event_date' => $startsAt->format('Y-m-d H:i:s')]);
        $application = $this->application($activity);
        $response = $this->actingAs($owner)->get(route('student_org.volunteers.show', $activity))->assertOk();
        $response->assertSee('action="'.route('student_org.volunteers.approve', $application).'"', false)
            ->assertSee('action="'.route('student_org.volunteers.decline', $application).'"', false);

        $this->travelTo($startsAt);
        foreach (['approve', 'decline'] as $decision) {
            $this->post(route('student_org.volunteers.'.$decision, $application))->assertSessionHasErrors($decision);
        }
        $this->assertSame('pending', $application->fresh()->status);
        $this->assertNull($application->fresh()->decided_at);
        Notification::assertNothingSent();
    }

    #[DataProvider('initiatorRoles')]
    public function test_past_applicant_records_and_original_documents_remain_available_only_to_their_owners(string $role): void
    {
        $owner = $this->account($role);
        $activity = $this->opportunity($owner, ['event_date' => now('Asia/Manila')->subDay()->format('Y-m-d H:i:s')]);
        $application = $this->application($activity);
        $attachments = [];
        foreach (['pdf', 'xlsx'] as $extension) {
            $bytes = DocumentFixtures::{$extension}();
            $path = 'volunteer_documents/retained.'.$extension;
            Storage::disk('local')->put($path, $bytes);
            $attachments[] = [$application->attachments()->create([
                'original_name' => 'retained.'.$extension, 'file_path' => $path, 'size' => strlen($bytes),
            ]), $bytes];
        }
        $this->actingAs($owner)->get(route('student_org.volunteers.show', $activity))->assertOk()
            ->assertSee('Recruitment closed')->assertSee('retained.pdf')->assertSee('retained.xlsx');
        foreach ([$owner, $application->applicant] as $user) {
            foreach ($attachments as [$attachment, $bytes]) {
                $this->actingAs($user)->get(route('volunteer_applications.documents.view', $attachment))->assertOk();
                $this->get(route('volunteer_applications.documents.content', $attachment))->assertOk()->assertContent($bytes);
                $this->get(route('volunteer_applications.documents.download', $attachment))
                    ->assertDownload($attachment->original_name)->assertStreamedContent($bytes);
            }
        }
        $outsider = $this->account($role);
        $this->actingAs($outsider)->get(route('student_org.volunteers.show', $activity))->assertForbidden();
        foreach (['view', 'content', 'download'] as $action) {
            $this->get(route('volunteer_applications.documents.'.$action, $attachments[0][0]))->assertForbidden();
        }
        $this->post(route('student_org.volunteers.decline', $application))->assertForbidden();
        $this->assertSame('pending', $application->fresh()->status);
        $this->assertSame(2, $application->attachments()->count());
    }

    public function test_waitlisted_applicants_do_not_qualify_for_attendance(): void
    {
        $activity = $this->opportunity($this->account('student_org'));
        $waiting = $this->application($activity, 'waitlisted');
        $session = AttendanceSession::create([
            'project_id' => $activity->project_id, 'qr_token' => Str::random(40),
            'latitude' => 14.5995, 'longitude' => 120.9842, 'radius_meters' => 50,
            'opens_at' => now()->subHour(), 'closes_at' => now()->addHour(), 'status' => 'open',
        ]);
        $challenge = Str::random(64);
        DB::table('attendance_scan_challenges')->insert([
            'attendance_session_id' => $session->id, 'user_id' => $waiting->user_id,
            'challenge_hash' => hash('sha256', $challenge), 'expires_at' => now()->addMinutes(2),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($waiting->applicant)->postJson(route('attendance.scan.submit', $session->qr_token), [
            'action' => 'check_in', 'scan_challenge' => $challenge, 'latitude' => $session->latitude, 'longitude' => $session->longitude,
        ])->assertOk()->assertJsonPath('status', 'not_enrolled');
        $this->assertDatabaseMissing('attendance_records', ['user_id' => $waiting->user_id, 'check_in_status' => 'Present']);
    }

    public function test_waitlisted_applicants_can_leave_even_if_attendance_was_recorded_through_a_separate_enrollment(): void
    {
        $activity = $this->opportunity($this->account('student_org'));
        $waiting = $this->application($activity, 'waitlisted');
        $session = AttendanceSession::create([
            'project_id' => $activity->project_id, 'qr_token' => Str::random(40),
            'latitude' => 14.5995, 'longitude' => 120.9842, 'radius_meters' => 50,
            'opens_at' => now()->subHour(), 'closes_at' => now()->addHour(), 'status' => 'open',
        ]);
        $record = AttendanceRecord::create([
            'session_id' => $session->id, 'user_id' => $waiting->user_id,
            'status' => 'valid', 'attendance_source' => 'qr', 'check_in_at' => now(),
        ]);
        $this->actingAs($waiting->applicant)->get(route('participant.applications'))->assertOk()->assertSee('Leave waitlist');
        $this->post(route('participant.applications.withdraw', $waiting))->assertSessionHasNoErrors();
        $this->assertSame('withdrawn', $waiting->fresh()->status);
        $this->assertDatabaseHas('attendance_records', ['id' => $record->id]);
    }

    public function test_mail_failure_keeps_in_app_waitlist_and_vacancy_notifications(): void
    {
        Notification::swap(new ChannelManager($this->app));
        Event::listen(MessageSending::class, static function (): void {
            throw new \RuntimeException('Simulated mail outage');
        });
        $owner = $this->account('student_org');
        $activity = $this->opportunity($owner);
        $selected = $this->application($activity);
        $waiting = $this->application($activity);
        $this->actingAs($owner)->post(route('student_org.volunteers.approve', $selected))->assertSessionHasNoErrors();
        $this->assertSame('waitlisted', $waiting->fresh()->status);
        $this->assertSame(1, $waiting->applicant->notifications()->count());
        $this->actingAs($selected->applicant)->post(route('participant.applications.withdraw', $selected))->assertSessionHasNoErrors();
        $this->assertSame('Volunteer slot available', $owner->notifications()->firstOrFail()->data['title']);
    }

    public function test_failed_reapplication_preserves_previous_documents_and_cleans_new_uploads(): void
    {
        $activity = $this->opportunity($this->account('student_org'));
        $application = $this->application($activity, 'withdrawn');
        Storage::disk('local')->put('volunteer_documents/original.pdf', 'original');
        $attachment = $application->attachments()->create([
            'original_name' => 'original.pdf', 'file_path' => 'volunteer_documents/original.pdf', 'size' => 8,
        ]);
        VolunteerApplicationAttachment::creating(static function (): void {
            throw new \RuntimeException('Simulated document failure');
        });
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($application->applicant)->post(route('participant.activities.apply', $activity), $this->documents());
            $this->fail('A failed document save must abort the application.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated document failure', $exception->getMessage());
        } finally {
            VolunteerApplicationAttachment::flushEventListeners();
        }
        $this->assertSame('withdrawn', $application->fresh()->status);
        $this->assertDatabaseHas('volunteer_application_attachments', ['id' => $attachment->id]);
        $this->assertSame(['volunteer_documents/original.pdf'], Storage::disk('local')->allFiles('volunteer_documents'));
        Notification::assertNothingSent();
    }
}
