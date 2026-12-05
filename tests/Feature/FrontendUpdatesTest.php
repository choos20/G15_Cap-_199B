<?php

namespace Tests\Feature;

use App\Http\Middleware\ExpireInactiveSession;
use App\Support\FrontendAssets;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class FrontendUpdatesTest extends TestCase
{
    private string $fixturePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixturePath = storage_path('framework/testing/frontend-'.bin2hex(random_bytes(8)));
        File::ensureDirectoryExists($this->fixturePath.'/public/css');
        File::ensureDirectoryExists($this->fixturePath.'/resources/views');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->fixturePath);
        parent::tearDown();
    }

    private function assets(): FrontendAssets
    {
        return new FrontendAssets($this->fixturePath, $this->fixturePath.'/public');
    }

    public function test_equal_size_changes_with_identical_build_timestamps_change_asset_urls_and_frontend_versions(): void
    {
        $path = $this->fixturePath.'/public/css/example.css';
        File::put($path, 'body{color:#087a7d}');
        touch($path, 315532801);
        $initial = $this->assets();
        $url = $initial->url('css/example.css');
        $version = $initial->version();
        $size = filesize($path);

        File::put($path, 'body{color:#b42318}');
        touch($path, 315532801);
        clearstatcache(true, $path);
        $updated = $this->assets();

        $this->assertSame($size, filesize($path));
        $this->assertSame(315532801, filemtime($path));
        $this->assertNotSame($url, $updated->url('css/example.css'));
        $this->assertNotSame($version, $updated->version());
        $this->assertSame($updated->version(), $this->assets()->version());
    }

    public function test_frontend_version_tracks_templates_and_built_bundles_but_ignores_uploads(): void
    {
        $initial = $this->assets()->version();
        File::put($this->fixturePath.'/resources/views/example.blade.php', '<p>Updated</p>');
        $templateVersion = $this->assets()->version();
        $this->assertNotSame($initial, $templateVersion);

        File::ensureDirectoryExists($this->fixturePath.'/public/build');
        File::put($this->fixturePath.'/public/build/manifest.json', '{"app":{"file":"assets/app-new.js"}}');
        $bundleVersion = $this->assets()->version();
        $this->assertNotSame($templateVersion, $bundleVersion);

        File::ensureDirectoryExists($this->fixturePath.'/public/storage');
        File::put($this->fixturePath.'/public/storage/proposal.txt', 'Private uploaded document');
        $this->assertSame($bundleVersion, $this->assets()->version());

        File::delete($this->fixturePath.'/resources/views/example.blade.php');
        $this->assertNotSame($bundleVersion, $this->assets()->version());
    }

    public function test_update_checks_are_uncached_stateless_and_do_not_extend_idle_sessions(): void
    {
        $activity = now()->timestamp - 120;
        $this->app['session.store']->put(ExpireInactiveSession::SESSION_KEY, $activity);

        $response = $this->getJson(route('app.version'))->assertOk()->assertJsonStructure(['version']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $response->json('version'));
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($response->headers->hasCacheControlDirective('no-cache'));
        $this->assertSame([], $response->headers->getCookies());
        $this->assertSame($activity, $this->app['session.store']->get(ExpireInactiveSession::SESSION_KEY));
        $this->assertNotContains('web', Route::getRoutes()->getByName('app.version')->gatherMiddleware());
    }

    public function test_public_pages_receive_versioned_update_assets_and_uncached_html(): void
    {
        $response = $this->get(route('login'))->assertOk()
            ->assertSee('data-app-update', false)
            ->assertSee('Save your work, then refresh to use the latest version.')
            ->assertSee(app(FrontendAssets::class)->url('js/app-update.js'), false)
            ->assertSee(app(FrontendAssets::class)->url('css/app-update.css'), false);

        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }
}
