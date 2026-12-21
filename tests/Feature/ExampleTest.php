<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_public_homepage_loads_with_seo_metadata_and_structured_data(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertHeaderMissing('X-Robots-Tag');
        $response->assertHeader('Cache-Control', 'max-age=300, public');
        $response->assertSee('<meta property="og:site_name" content="ProjectLink | HNU">', false);
        $response->assertSee('ProjectLink – HNU Community Extension Project Management System', false);
        $response->assertSee('<meta name="description" content="ProjectLink is a Community Extension Project Monitoring and Volunteer Management System of Holy Name University (HNU). It centralizes project proposals, monitoring, volunteer participation, attendance, narrative reports, and certificate management.">', false);
        $response->assertSee('<link rel="canonical" href="https://hnuprojectlink.com/">', false);
        $response->assertSee('<meta name="robots" content="index, follow">', false);
        $response->assertSee('<meta property="og:url" content="https://hnuprojectlink.com/">', false);
        $response->assertSee('<meta property="og:image" content="https://hnuprojectlink.com/images/Logo_nobg.png">', false);
        $response->assertSee('<meta name="twitter:card" content="summary">', false);
        $response->assertSee('<meta name="theme-color" content="#0f5132">', false);
        $response->assertSee('href="'.route('login').'"', false);
        $response->assertSee('images/Logo_nobg.png', false);

        // Verify all required features are present.
        foreach ([
            'Community Extension Proposal Management',
            'Project Monitoring and Tracking',
            'Volunteer Management',
            'Participant Applications',
            'Attendance Monitoring',
            'Narrative Report Submission',
            'Certificate Management',
            'Evaluation and Reporting',
        ] as $feature) {
            $response->assertSee($feature, false);
        }

        // Verify JSON-LD parses cleanly and contains required schema types.
        $html = $response->getContent();
        $this->assertSame(1, preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches));
        $jsonLd = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        $types = array_column($jsonLd['@graph'] ?? [], '@type');
        $this->assertContains('WebSite', $types);
        $this->assertContains('SoftwareApplication', $types);
        $this->assertContains('CollegeOrUniversity', $types);
    }

    public function test_login_page_remains_accessible_and_is_marked_noindex(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $response->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_private_routes_remain_protected_and_marked_noindex(): void
    {
        foreach (['/dashboard', '/celp-head', '/celp-secretary', '/celp-coordinator', '/csa-director', '/student-org', '/participant', '/users'] as $path) {
            $response = $this->get($path);

            $response->assertRedirect(route('login'));
            $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        }
    }
}
