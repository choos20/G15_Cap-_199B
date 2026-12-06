<?php

namespace Tests\Feature;

use App\Models\Template;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class NavigationBehaviorTest extends TestCase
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
            $table->string('role');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->softDeletes('archived_at');
            $table->id();
            $table->foreignId('created_by');
            $table->string('status');
        });

        Schema::create('templates', function (Blueprint $table) {
            $table->id();
            $table->timestamp('archived_at')->nullable();
            $table->string('original_name');
            $table->string('file_path');
            $table->foreignId('uploaded_by');
            $table->string('source')->nullable();
            $table->timestamps();
        });
    }

    public function test_navigation_and_document_actions_stay_in_the_current_tab_for_every_role(): void
    {
        foreach (['participant', 'student_org', 'college_department', 'celp_secretary', 'coordinator', 'celp_head', 'csa_director'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $template = Template::create([
                'original_name' => 'Requirements & forms.pdf',
                'file_path' => 'templates/requirements.pdf',
                'uploaded_by' => $user->id,
                'source' => 'celp',
            ]);

            $response = $this->actingAs($user)->followingRedirects()->get(route('templates.index'))->assertOk();
            $xpath = $this->document((string) $response->getContent());
            $this->assertSame(1, $xpath->query('//body[@data-confirm-submissions]')->length, $role);
            $this->assertSame(1, $xpath->query('//dialog[@id="cfm" and @aria-describedby="cfm-body"]')->length, $role);
            $this->assertSame(1, $xpath->query('//script[contains(@src, "submission-confirmation.js")]')->length, $role);
            $navigation = $xpath->query('//nav[contains(concat(" ", normalize-space(@class), " "), " nav ")]//a');
            $this->assertGreaterThan(3, $navigation->length, $role);
            if (! in_array($role, ['student_org', 'college_department'], true)) {
                $this->assertSame(0, $xpath->query('//nav//details[contains(@class, "nav-group--initiator")]')->length, $role);
                foreach (['projects.create', 'student_org.volunteers', 'org.about.edit', 'student_org.reports'] as $initiatorRoute) {
                    $this->assertSame(0, $xpath->query('//nav//a[@href="'.route($initiatorRoute).'"]')->length, $role);
                }
            }
            $this->assertSame(in_array($role, ['celp_secretary', 'coordinator', 'celp_head', 'csa_director'], true) ? 1 : 0,
                $xpath->query('//nav//a[@href="'.route('projects.tracking.index').'"]')->length, $role);

            // Normal anchors and forms retain native navigation and history.
            foreach ($xpath->query('//a | //form | //button') as $element) {
                $this->assertContains($element->getAttribute('target'), ['', '_self'], $role);
                $this->assertContains($element->getAttribute('formtarget'), ['', '_self'], $role);
            }

            $preview = $xpath->query('//a[@data-file-preview and @href="'.route('templates.preview', $template).'"]');
            $this->assertSame(1, $preview->length, $role);
            $this->assertSame('Requirements & forms.pdf', $preview->item(0)->getAttribute('data-preview-name'));
            $this->assertSame(route('templates.preview.content', $template), $preview->item(0)->getAttribute('data-preview-url'));
            $this->assertSame(route('templates.download', $template), $preview->item(0)->getAttribute('data-download-url'));
            $this->assertSame(1, $xpath->query('//a[@href="'.route('templates.download', $template).'" and not(@data-file-preview)]')->length);
            $this->assertSame(1, $xpath->query('//script[@type="module" and contains(@src, "proposal-upload-preview")]')->length);
        }
    }

    public function test_template_management_keeps_preview_and_download_as_separate_actions(): void
    {
        $user = User::factory()->create(['role' => 'celp_head']);
        $template = Template::create([
            'original_name' => 'requirements.docx',
            'file_path' => 'templates/requirements.docx',
            'uploaded_by' => $user->id,
            'source' => 'celp',
        ]);

        $response = $this->actingAs($user)->get(route('templates.manage'))->assertOk();
        $xpath = $this->document((string) $response->getContent());

        $this->assertSame(1, $xpath->query('//a[@data-file-preview and @data-preview-url="'.route('templates.preview.content', $template).'"]')->length);
        $this->assertSame(1, $xpath->query('//a[@href="'.route('templates.download', $template).'" and not(@data-file-preview)]')->length);
        $this->assertSame(0, $xpath->query('//form[@target and @target!="_self"] | //button[@formtarget and @formtarget!="_self"]')->length);
    }

    public function test_both_initiator_roles_get_the_requested_workflow_order(): void
    {
        foreach (['student_org', 'college_department'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $response = $this->actingAs($user)->get(route('templates.index'))->assertOk();
            $xpath = $this->document($response->getContent());
            $nav = $xpath->query('//nav[contains(concat(" ", normalize-space(@class), " "), " nav ")]')->item(0);
            $topLevel = $xpath->query('./a/span | ./details/summary/span', $nav);
            $this->assertSame([
                'Dashboard', 'Proposals', 'Activities & Volunteers', 'Organizations', 'Reports', 'Account Security',
            ], array_map(fn ($node) => trim($node->textContent), iterator_to_array($topLevel)), $role);

            foreach ([
                'initiator-proposal-links' => ['Forms & Requirements', 'Submit Proposal', 'My Proposals'],
                'initiator-activity-links' => ['Browse Activities', 'Volunteer Applications', 'Attendance', 'Evaluations'],
                'initiator-organization-links' => ['My Organization Profile', 'Browse Organizations'],
            ] as $id => $expected) {
                $labels = $xpath->query('//*[@id="'.$id.'"]/a/span');
                $this->assertSame($expected, array_map(fn ($node) => trim($node->textContent), iterator_to_array($labels)), $role);
                $this->assertSame(1, $xpath->query('//details/summary[@aria-controls="'.$id.'"]')->length);
            }
            $this->assertSame(1, $xpath->query('//nav//a[@aria-current="page"]')->length);
            $this->assertSame(1, $xpath->query('//nav//details[@open]')->length);
        }
    }

    public function test_template_title_is_not_double_escaped(): void
    {
        $user = User::factory()->create(['role' => 'participant']);
        $response = $this->actingAs($user)->get(route('templates.index'))->assertOk();
        $xpath = $this->document($response->getContent());
        $this->assertSame(1, $xpath->query('//h2[normalize-space(.)="Forms & Requirements"]')->length);
    }

    public function test_navigation_keeps_related_pages_in_one_current_group(): void
    {
        $cases = [
            ['student_org.dashboard', 'Dashboard', null],
            ['templates.index', 'Forms & Requirements', 'Proposals'],
            ['projects.create', 'Submit Proposal', 'Proposals'],
            ['student_org.csa_compliance', 'Submit Proposal', 'Proposals'],
            ['projects.csa_compliance.show', 'My Proposals', 'Proposals'],
            ['student_org.proposals', 'My Proposals', 'Proposals'],
            ['projects.edit', 'My Proposals', 'Proposals'],
            ['projects.show_review', 'My Proposals', 'Proposals'],
            ['projects.tracking.index', 'My Proposals', 'Proposals'],
            ['projects.tracking.show', 'My Proposals', 'Proposals'],
            ['projects.attachments.preview', 'My Proposals', 'Proposals'],
            ['activities.show', 'Browse Activities', 'Activities & Volunteers'],
            ['student_org.volunteers', 'Volunteer Applications', 'Activities & Volunteers'],
            ['student_org.volunteers.show', 'Volunteer Applications', 'Activities & Volunteers'],
            ['volunteer_applications.documents.view', 'Volunteer Applications', 'Activities & Volunteers'],
            ['student_org.attendance.records', 'Attendance', 'Activities & Volunteers'],
            ['evaluations.encode', 'Evaluations', 'Activities & Volunteers'],
            ['org.about.edit', 'My Organization Profile', 'Organizations'],
            ['organizations.show', 'Browse Organizations', 'Organizations'],
            ['student_org.reports.show', 'Reports', null],
            ['account.security', 'Account Security', null],
        ];
        foreach (['student_org', 'college_department'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach ($cases as [$routeName, $expectedLink, $expectedGroup]) {
                $route = Route::getRoutes()->getByName($routeName);
                $this->assertNotNull($route, $routeName);
                // Render the real shared layout with the named route context,
                // without coupling navigation checks to each page's data tables.
                $this->app['request']->setRouteResolver(fn () => $route);
                $xpath = $this->document(view('layouts.admin', ['errors' => new ViewErrorBag])->render());
                $context = $role.' on '.$routeName;
                $current = $xpath->query('//nav//a[@aria-current="page"]');
                $this->assertSame(1, $current->length, $context);
                $this->assertSame($expectedLink, trim($xpath->query('./span', $current->item(0))->item(0)->textContent), $context);
                $this->assertStringContainsString('active', $current->item(0)->getAttribute('class'), $context);
                $openGroups = $xpath->query('//nav//details[@open]/summary/span');
                $this->assertSame($expectedGroup === null ? [] : [$expectedGroup], array_map(fn ($node) => trim($node->textContent), iterator_to_array($openGroups)), $context);
            }
        }
    }

    public function test_navigation_hides_a_group_when_no_links_are_permitted(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'participant']));
        $html = Blade::render(
            '<x-sidebar-group id="restricted-proposals" label="Proposals" icon="file" :items="$items" />',
            ['items' => [['route' => 'projects.create', 'patterns' => ['projects.create'], 'label' => 'Submit Proposal', 'icon' => 'plus']]],
        );
        $this->assertStringNotContainsString('<details', $html);
        $this->assertStringNotContainsString(route('projects.create'), $html);
    }

    private function document(string $html): DOMXPath
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new DOMDocument;
            $document->loadHTML('<?xml encoding="UTF-8">'.$html);

            return new DOMXPath($document);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
