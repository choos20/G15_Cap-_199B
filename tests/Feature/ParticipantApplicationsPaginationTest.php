<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Project;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ParticipantApplicationsPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_participant_applications_are_paginated_and_filters_are_preserved(): void
    {
        $organizer = User::factory()->create([
            'role' => 'student_org',
            'organization_name' => 'Community Volunteers',
            'org_classification' => 'co_curricular',
            'username' => 'organizer-'.Str::uuid(),
        ]);
        $participant = User::factory()->create([
            'role' => 'participant',
            'must_change_password' => false,
            'username' => 'participant-'.Str::uuid(),
        ]);

        for ($index = 0; $index < 12; $index++) {
            $project = Project::create([
                'title' => 'Activity '.$index,
                'created_by' => $organizer->id,
                'status' => 'csa_cleared',
            ]);
            $announcement = Announcement::create([
                'project_id' => $project->id,
                'created_by' => $organizer->id,
                'title' => 'Activity '.$index,
                'status' => 'published',
                'slots_needed' => 10,
            ]);

            VolunteerApplication::create([
                'announcement_id' => $announcement->id,
                'user_id' => $participant->id,
                'status' => $index === 0 ? 'approved' : 'pending',
            ]);
        }

        $firstPage = $this->actingAs($participant)->get(route('participant.applications'));
        $paginator = $firstPage->viewData('applications');

        $firstPage->assertOk()
            ->assertSee('1&ndash;10 of 12', false)
            ->assertSee('Go to page 2', false)
            ->assertSee('Activity 11')
            ->assertDontSee('Activity 0');
        $this->assertSame(10, $paginator->perPage());
        $this->assertSame(12, $paginator->total());

        $secondPage = $this->get(route('participant.applications', ['page' => 2]));
        $secondPage->assertOk()
            ->assertSee('11&ndash;12 of 12', false)
            ->assertSee('Activity 0');

        $filtered = $this->get(route('participant.applications', ['status' => 'pending']));
        $filteredPaginator = $filtered->viewData('applications');
        $filtered->assertOk()->assertSee('1&ndash;10 of 11', false);
        $this->assertStringContainsString('status=pending', $filteredPaginator->url(2));

        $approved = $this->get(route('participant.applications', ['status' => 'approved']));
        $approved->assertOk()
            ->assertSee('1&ndash;1 of 1', false)
            ->assertSee('Activity 0')
            ->assertDontSee('Activity 1</a>', false);
    }
}
