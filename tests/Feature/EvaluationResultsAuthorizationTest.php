<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EvaluationResultsAuthorizationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('role')->default('participant');
            $table->boolean('must_change_password')->default(false);
            $table->timestamp('mfa_enabled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table): void {
            $table->softDeletes('archived_at');
            $table->id();
            $table->string('title');
            $table->foreignId('created_by');
            $table->string('status')->default('approved');
            $table->timestamps();
        });

        Schema::create('announcements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id');
            $table->foreignId('created_by');
            $table->string('title');
            $table->string('category')->default('General');
            $table->string('status')->default('published');
            $table->dateTime('event_date')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_non_officer_roles_cannot_open_any_evaluation_results_endpoint(): void
    {
        $owner = User::factory()->create(['role' => 'student_org']);
        $projectId = DB::table('projects')->insertGetId([
            'title' => 'Protected activity',
            'created_by' => $owner->id,
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $announcementId = DB::table('announcements')->insertGetId([
            'project_id' => $projectId,
            'created_by' => $owner->id,
            'title' => 'Protected evaluation',
            'category' => 'General',
            'status' => 'published',
            'event_date' => now()->subDay(),
            'published_at' => now()->subDay(),
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);

        foreach (['participant', 'student_org', 'college_department'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $requests = [
                route('evaluation_results.index'),
                route('evaluation_results.compare'),
                route('evaluation_results.export', ['format' => 'csv']),
                route('evaluation_results.show', $announcementId),
                route('evaluation_results.activity_export', ['announcement' => $announcementId, 'format' => 'csv']),
            ];

            foreach ($requests as $url) {
                $this->actingAs($user)->get($url)->assertForbidden($role.' should not access '.$url);
            }
        }
    }
}
