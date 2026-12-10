<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\ParticipantOpportunityFixtures;
use Tests\TestCase;

class SavedActivitiesTest extends TestCase
{
    use ParticipantOpportunityFixtures, RefreshDatabase;

    public function test_saving_is_idempotent_private_and_independent_of_applications(): void
    {
        $participant = $this->account();
        $other = $this->account();
        $activity = $this->opportunity($this->account('student_org'));
        $this->actingAs($participant)->get(route('participant.activities'))->assertOk()->assertSee('Save activity');
        $this->from(route('participant.activities'))->post(route('participant.activities.save', $activity))->assertRedirect(route('participant.activities'));
        $this->post(route('participant.activities.save', $activity))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('saved_activities', 1);
        $this->assertDatabaseCount('volunteer_applications', 0);
        $this->assertSame(1, $activity->fresh()->remainingSlots());
        $this->get(route('participant.saved'))->assertOk()->assertSee($activity->title);
        $this->get(route('participant.activities.show', $activity))->assertOk()->assertSee('aria-pressed="true"', false);

        $this->actingAs($other)->get(route('participant.saved'))->assertOk()
            ->assertViewHas('opportunities', fn ($items) => $items->total() === 0);
        $this->delete(route('participant.activities.unsave', $activity))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('saved_activities', 1);
        $this->post(route('participant.activities.save', $activity))->assertSessionHasNoErrors();
        $this->actingAs($participant)->delete(route('participant.activities.unsave', $activity))->assertSessionHasNoErrors();
        $this->delete(route('participant.activities.unsave', $activity))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('saved_activities', 1);
        $this->assertDatabaseHas('saved_activities', ['user_id' => $other->id, 'announcement_id' => $activity->id]);
        $this->get(route('participant.saved'))->assertOk()->assertSee("You haven't saved any available activities yet.", false);
    }

    public function test_activity_browse_uses_responsive_cards_and_preserves_participant_details_and_actions(): void
    {
        $participant = $this->account();
        $organizer = $this->account('student_org');
        $organizer->update(['organization_name' => 'Green Helpers']);
        $this->opportunity($organizer, [
            'title' => 'Neighborhood Cleanup',
            'description' => 'Help restore the riverside trail.',
            'event_date' => '2027-01-15 09:30:00',
            'event_location' => 'Riverside Park',
            'slots_needed' => 4,
            'application_deadline' => '2027-01-12 17:00:00',
        ]);

        $this->actingAs($participant)
            ->get(route('participant.activities'))
            ->assertOk()
            ->assertSee('class="ad-grid"', false)
            ->assertSee('<article class="ad-card">', false)
            ->assertSee('activity-directory-filters.css', false)
            ->assertSee('Neighborhood Cleanup')
            ->assertSee('Green Helpers')
            ->assertSee('Help restore the riverside trail.')
            ->assertSee('Riverside Park')
            ->assertSee('4 slots left')
            ->assertSee('Apply by')
            ->assertSee('Open')
            ->assertSee('Save activity')
            ->assertSee('View')
            ->assertSee('aria-label="Activity opportunities"', false)
            ->assertSee('aria-label="Filter activities by status"', false);
    }

    public function test_saved_lists_exclude_unavailable_posts_and_support_removal_after_archiving(): void
    {
        $participant = $this->account();
        $activity = $this->opportunity($this->account('student_org'));
        $this->actingAs($participant)->post(route('participant.activities.save', $activity))->assertSessionHasNoErrors();

        foreach ([['status' => 'draft'], ['status' => 'published', 'archived_at' => now()]] as $attributes) {
            $activity->forceFill($attributes)->save();
            $this->get(route('participant.saved'))->assertOk()->assertDontSee($activity->title);
            $this->post(route('participant.activities.save', $activity))->assertNotFound();
        }
        $this->delete(route('participant.activities.unsave', $activity))->assertRedirect();
        $this->assertDatabaseCount('saved_activities', 0);

        $activity->forceFill(['archived_at' => null])->save();
        $activity->project->update(['status' => 'pending']);
        $this->post(route('participant.activities.save', $activity))->assertNotFound();
        $activity->project->update(['status' => 'csa_cleared']);
        $activity->update(['category' => 'General']);
        $this->post(route('participant.activities.save', $activity))->assertNotFound();
    }

    public function test_closed_and_full_opportunities_can_be_saved_without_reserving_a_slot(): void
    {
        $participant = $this->account();
        $activity = $this->opportunity($this->account('student_org'), ['application_deadline' => now()->subDay()]);
        $this->application($activity, 'approved');
        $this->actingAs($participant)->post(route('participant.activities.save', $activity))->assertSessionHasNoErrors();
        $this->get(route('participant.saved', ['status' => 'closed']))->assertOk()->assertSee($activity->title)->assertDontSee('Join waitlist');
        $this->assertDatabaseCount('volunteer_applications', 1);
        $this->assertSame(0, $activity->fresh()->remainingSlots());
    }

    public function test_search_status_counts_and_pagination_remain_scoped_to_saved_opportunities(): void
    {
        $participant = $this->account();
        $owner = $this->account('student_org');
        $ids = [];
        for ($index = 0; $index < 11; $index++) {
            $ids[] = $this->opportunity($owner, ['title' => 'Saved community activity '.$index])->id;
        }
        $participant->savedActivities()->attach($ids);
        $this->opportunity($owner, ['title' => 'Unsaved exclusive opportunity']);

        $this->actingAs($participant)->get(route('participant.saved', ['q' => 'community', 'status' => 'open']))
            ->assertOk()->assertViewHas('statusCounts', fn ($counts) => $counts['all'] === 11)
            ->assertViewHas('opportunities', fn ($items) => $items->total() === 11 && $items->count() === 10 && str_contains($items->nextPageUrl(), 'q=community'));
        $this->get(route('participant.saved', ['q' => 'community', 'page' => 2]))->assertOk()
            ->assertViewHas('opportunities', fn ($items) => $items->total() === 11 && $items->count() === 1);
        $this->get(route('participant.saved', ['q' => 'exclusive']))->assertOk()
            ->assertViewHas('opportunities', fn ($items) => $items->total() === 0)
            ->assertViewHas('statusCounts', fn ($counts) => $counts['all'] === 0);
        $this->get(route('participant.saved', ['status' => 'invalid']))->assertSessionHasErrors('status');
    }

    public function test_guests_and_nonparticipants_cannot_manage_participant_bookmarks(): void
    {
        $owner = $this->account('student_org');
        $activity = $this->opportunity($owner);
        $this->get(route('participant.saved'))->assertRedirect();
        $this->post(route('participant.activities.save', $activity))->assertRedirect();
        $this->delete(route('participant.activities.unsave', $activity))->assertRedirect();
        foreach (['student_org', 'college_department', 'celp_head', 'coordinator', 'celp_secretary', 'csa_director'] as $role) {
            $this->actingAs($this->account($role))->get(route('participant.saved'))->assertForbidden();
            $this->post(route('participant.activities.save', $activity))->assertForbidden();
            $this->delete(route('participant.activities.unsave', $activity))->assertForbidden();
        }
        $this->assertDatabaseCount('saved_activities', 0);
    }

    public function test_deleting_an_activity_removes_its_bookmarks(): void
    {
        $participant = $this->account();
        $activity = $this->opportunity($this->account('student_org'));
        $participant->savedActivities()->attach($activity->id);
        DB::table('announcements')->where('id', $activity->id)->delete();
        $this->assertDatabaseCount('saved_activities', 0);
    }
}
