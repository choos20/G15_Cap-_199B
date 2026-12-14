<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class DashboardWelcomeDateTest extends TestCase
{
    public function test_welcome_date_uses_the_configured_display_timezone(): void
    {
        config(['app.display_timezone' => 'Asia/Manila']);
        $this->travelTo(Carbon::parse('2026-12-14 16:41:00', 'UTC'));

        $html = Blade::render('<x-dashboard-welcome :typewriter="false" />');

        $this->assertStringContainsString('<time datetime="2026-12-15">Tue, Dec 15, 2026</time>', $html);
        $this->assertStringContainsString('Holy Name University', $html);
    }
}
