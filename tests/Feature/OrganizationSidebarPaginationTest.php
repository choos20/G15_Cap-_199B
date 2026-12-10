<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Project;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrganizationSidebarPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_organization_sidebar_lists_are_paginated(): void
    {
        $organization = User::factory()->create([
            'role' => 'student_org',
            'must_change_password' => false,
            'username' => 'org-'.Str::uuid(),
            'organization_name' => 'Community Volunteers',
        ]);

        for ($index = 0; $index < 11; $index++) {
            $project = Project::create([
                'title' => 'Proposal '.$index,
                'created_by' => $organization->id,
                'status' => 'approved',
            ]);
            $announcement = Announcement::create([
                'project_id' => $project->id,
                'created_by' => $organization->id,
                'title' => 'Activity '.$index,
                'status' => 'published',
                'slots_needed' => 10,
                'event_date' => now()->subDays($index + 1),
            ]);

            VolunteerApplication::create([
                'announcement_id' => $announcement->id,
                'user_id' => User::factory()->create([
                    'role' => 'participant',
                    'must_change_password' => false,
                    'username' => 'participant-'.$index.'-'.Str::uuid(),
                ])->id,
                'status' => 'pending',
            ]);
        }
        for ($index = 0; $index < 10; $index++) {
            VolunteerApplication::create([
                'announcement_id' => $announcement->id,
                'user_id' => User::factory()->create([
                    'role' => 'participant',
                    'must_change_password' => false,
                    'username' => 'applicant-'.$index.'-'.Str::uuid(),
                ])->id,
                'status' => 'pending',
            ]);
        }

        $proposals = $this->actingAs($organization)->get(route('student_org.proposals'));
        $proposalPaginator = $proposals->viewData('projects');
        $proposals->assertOk()->assertSee('1&ndash;10 of 11', false);
        $this->assertSame(10, $proposalPaginator->perPage());
        $this->assertSame(11, $proposalPaginator->total());

        $volunteers = $this->get(route('student_org.volunteers'));
        $volunteerPaginator = $volunteers->viewData('announcements');
        $volunteers->assertOk()->assertSee('1&ndash;10 of 11', false);
        $this->assertSame(10, $volunteerPaginator->perPage());

        $applicants = $this->get(route('student_org.volunteers.show', $announcement));
        $applicantPaginator = $applicants->viewData('applications');
        $applicants->assertOk()->assertSee('1&ndash;10 of 11', false);
        $this->assertSame(10, $applicantPaginator->perPage());

        $evaluations = $this->get(route('student_org.evaluations'));
        $evaluationPaginator = $evaluations->viewData('activities');
        $evaluations->assertOk()->assertSee('1&ndash;10 of 11', false);
        $this->assertSame(10, $evaluationPaginator->perPage());
    }
}
