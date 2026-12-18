<?php

namespace Tests\Feature;

use App\Http\Controllers\OrganizationDirectoryController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrganizationDirectorySortingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('role')->default('participant');
            $table->boolean('is_active')->nullable();
            $table->string('organization_name')->nullable();
            $table->string('org_acronym')->nullable();
            $table->string('org_college')->nullable();
            $table->text('org_description')->nullable();
            $table->json('org_advocacies')->nullable();
            $table->string('org_classification')->nullable();
            $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        Schema::create('org_officers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by');
            $table->string('status');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable();
            $table->foreignId('created_by');
            $table->string('status');
            $table->dateTime('event_date')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_directory_supports_name_and_registration_date_sorting(): void
    {
        $this->organization('Bravo Organization', '2026-02-01');
        $this->organization('Alpha Organization', '2026-03-01');
        $this->organization('Charlie Organization', '2026-01-01');

        foreach ([
            ['name_desc', ['Charlie Organization', 'Bravo Organization', 'Alpha Organization']],
            ['newest', ['Alpha Organization', 'Bravo Organization', 'Charlie Organization']],
            ['oldest', ['Charlie Organization', 'Bravo Organization', 'Alpha Organization']],
        ] as [$sort, $expected]) {
            $view = app(OrganizationDirectoryController::class)->index(
                Request::create('/organizations', 'GET', ['sort' => $sort])
            );

            $this->assertSame($expected, $view->getData()['organizations']->pluck('organization_name')->all());
            $this->assertSame($sort, $view->getData()['sort']);
        }

        $defaultView = app(OrganizationDirectoryController::class)->index(
            Request::create('/organizations', 'GET')
        );

        $this->assertSame(
            ['Alpha Organization', 'Bravo Organization', 'Charlie Organization'],
            $defaultView->getData()['organizations']->pluck('organization_name')->all()
        );
        $this->assertSame('name_asc', $defaultView->getData()['sort']);
    }

    public function test_directory_keeps_cards_aligned_and_summarizes_extra_advocacy_tags(): void
    {
        $organization = $this->organization('UBSA', '2026-03-01');
        $organization->update([
            'org_advocacies' => [
                'education',
                'technology_literacy',
                'environment',
                'health',
                'livelihood',
                'disaster_response',
                'youth_development',
            ],
        ]);
        $this->organization('Neighbor Organization', '2026-02-01');

        $response = $this->actingAs($this->organization('Directory Viewer', '2026-01-01'))
            ->get(route('organizations.index'))
            ->assertOk()
            ->assertSee('class="od-grid"', false)
            ->assertSee('class="od-card"', false)
            ->assertSee('align-items:stretch', false)
            ->assertSee('height:100%', false)
            ->assertSee('+4 more')
            ->assertSee('Disaster response')
            ->assertSee('Youth development')
            ->assertSee('title="Health, Livelihood, Disaster response, Youth development"', false);

        $this->assertStringContainsString('grid-auto-rows:24px', $response->getContent());
    }

    private function organization(string $name, string $createdAt): User
    {
        $organization = User::factory()->create([
            'role' => 'student_org',
            'organization_name' => $name,
            'is_active' => true,
            'org_advocacies' => ['education'],
            'org_classification' => 'co_curricular',
        ]);
        $timestamp = Carbon::parse($createdAt);
        DB::table('users')->where('id', $organization->id)->update([
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        return $organization;
    }
}
