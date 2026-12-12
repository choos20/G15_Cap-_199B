<?php

namespace Tests\Feature;

use App\Http\Controllers\OrgProfileController;
use App\Http\Controllers\ProfilePhotoController;
use App\Models\OrgOfficer;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ProfileAvatarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('participant');
            $table->string('profile_photo_path')->nullable();
            $table->string('org_logo')->nullable();
            $table->binary('org_logo_data')->nullable();
            $table->string('org_logo_mime')->nullable();
            $table->string('org_acronym')->nullable();
            $table->string('org_college')->nullable();
            $table->unsignedSmallInteger('org_year_founded')->nullable();
            $table->text('org_description')->nullable();
            $table->text('org_vision')->nullable();
            $table->text('org_mission')->nullable();
            $table->text('org_goals')->nullable();
            $table->json('org_advocacies')->nullable();
            $table->timestamp('org_profile_updated_at')->nullable();
            $table->timestamps();
        });
        Schema::create('org_officers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('name');
            $table->string('position');
            $table->string('email')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('avatar_path')->nullable();
            $table->timestamps();
        });
    }

    public function test_saving_an_unchanged_organization_profile_does_not_update_it(): void
    {
        $organization = $this->createUser('student_org');
        $savedAt = now()->subDay()->startOfSecond();
        $organization->forceFill([
            'org_acronym' => 'TEST',
            'org_college' => 'College of Testing',
            'org_year_founded' => 2020,
            'org_profile_updated_at' => $savedAt,
            'org_advocacies' => [],
        ])->save();
        $organization->refresh();

        $this->mockRedirector('route', ['org.about.edit'], new RedirectResponse('/student-org/about'));
        $request = Request::create('/student-org/about', 'POST', [
            'org_acronym' => 'TEST',
            'org_college' => 'College of Testing',
            'org_year_founded' => '2020',
        ]);
        $request->setUserResolver(fn () => $organization);

        app(OrgProfileController::class)->update($request);

        $organization->refresh();
        $this->assertTrue($organization->org_profile_updated_at->equalTo($savedAt));
        $this->assertSame('No changes were made to your organization profile.', session('status'));
    }

    public function test_any_user_can_upload_and_remove_their_own_profile_photo(): void
    {
        $user = $this->createUser('participant');
        $this->mockBackRedirect();

        $request = Request::create('/account/profile-photo', 'POST');
        $request->files->set('profile_photo', $this->fakeImage());
        $request->setUserResolver(fn () => $user);

        app(ProfilePhotoController::class)->update($request);

        $user->refresh();
        $this->assertNotNull($user->profile_photo_path);
        Storage::disk('public')->assertExists($user->profile_photo_path);

        $this->mockBackRedirect();
        $removeRequest = Request::create('/account/profile-photo', 'DELETE');
        $removeRequest->setUserResolver(fn () => $user);
        app(ProfilePhotoController::class)->destroy($removeRequest);

        $user->refresh();
        $this->assertNull($user->profile_photo_path);
    }

    public function test_profile_photo_upload_rejects_images_below_the_minimum_resolution(): void
    {
        $user = $this->createUser('participant');
        $request = Request::create('/account/profile-photo', 'POST');
        $request->files->set('profile_photo', $this->fakeImage(128, 128));
        $request->setUserResolver(fn () => $user);

        try {
            app(ProfilePhotoController::class)->update($request);
            $this->fail('A low-resolution profile photo should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('profile_photo', $exception->errors());
        }

        $this->assertNull($user->fresh()->profile_photo_path);
        $this->assertSame([], Storage::disk('public')->allFiles('profile_photos'));
    }

    public function test_only_celp_head_can_replace_another_accounts_profile_photo(): void
    {
        $head = $this->createUser('celp_head');
        $participant = $this->createUser('participant');
        $this->mockBackRedirect();

        $request = Request::create('/users/'.$participant->id.'/profile-photo', 'POST');
        $request->files->set('profile_photo', $this->fakeImage());
        $request->setUserResolver(fn () => $head);
        app(ProfilePhotoController::class)->updateManaged($request, $participant);

        $participant->refresh();
        $this->assertNotNull($participant->profile_photo_path);
        Storage::disk('public')->assertExists($participant->profile_photo_path);

        $coordinator = $this->createUser('coordinator');
        $unauthorized = Request::create('/users/'.$participant->id.'/profile-photo', 'POST');
        $unauthorized->setUserResolver(fn () => $coordinator);

        try {
            app(ProfilePhotoController::class)->updateManaged($unauthorized, $participant);
            $this->fail('Only the CELP Head should manage another account profile photo.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_student_organization_president_can_update_a_co_officer_photo(): void
    {
        $organization = $this->createUser('student_org');
        $officerId = DB::table('org_officers')->insertGetId([
            'user_id' => $organization->id,
            'name' => 'Co-officer',
            'position' => 'Secretary',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $officer = OrgOfficer::findOrFail($officerId);
        $this->mockRouteRedirect('org.about.edit', ['tab' => 'officers']);

        $request = Request::create('/student-org/about/officers/'.$officer->id.'/avatar', 'POST');
        $request->files->set('avatar', $this->fakeImage());
        $request->setUserResolver(fn () => $organization);

        app(OrgProfileController::class)->updateOfficerAvatar($request, $officer);

        $officer->refresh();
        $this->assertNotNull($officer->avatar_path);
        Storage::disk('public')->assertExists($officer->avatar_path);
    }

    public function test_officer_photos_use_database_storage_when_available(): void
    {
        Schema::table('org_officers', function (Blueprint $table) {
            $table->binary('avatar_data')->nullable();
            $table->string('avatar_mime', 100)->nullable();
        });

        $organization = $this->createUser('student_org');
        $officerId = DB::table('org_officers')->insertGetId([
            'user_id' => $organization->id,
            'name' => 'Database Officer',
            'position' => 'Secretary',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $officer = OrgOfficer::findOrFail($officerId);
        $this->mockRouteRedirect('org.about.edit', ['tab' => 'officers']);

        $request = Request::create('/student-org/about/officers/'.$officer->id.'/avatar', 'POST');
        $request->files->set('avatar', $this->fakeImage());
        $request->setUserResolver(fn () => $organization);

        app(OrgProfileController::class)->updateOfficerAvatar($request, $officer);

        $officer->refresh();
        $this->assertNull($officer->avatar_path);
        $this->assertNotNull($officer->avatar_data);
        $this->assertSame('image/png', $officer->avatar_mime);

        $showRequest = Request::create('/student-org/about/officers/'.$officer->id.'/avatar', 'GET');
        $showRequest->setUserResolver(fn () => $organization);
        $response = app(OrgProfileController::class)->showOfficerAvatar($showRequest, $officer);

        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertNotEmpty($response->getContent());
    }

    public function test_new_officer_can_be_created_with_an_optional_photo(): void
    {
        Schema::table('org_officers', function (Blueprint $table) {
            $table->binary('avatar_data')->nullable();
            $table->string('avatar_mime', 100)->nullable();
        });

        $organization = $this->createUser('student_org');
        $this->mockRouteRedirect('org.about.edit', ['tab' => 'officers']);

        $request = Request::create('/student-org/about/officers', 'POST', [
            'name' => 'New Officer',
            'position' => 'Treasurer',
            'email' => 'officer@example.test',
        ]);
        $request->files->set('avatar', $this->fakeImage());
        $request->setUserResolver(fn () => $organization);

        app(OrgProfileController::class)->storeOfficer($request);

        $officer = OrgOfficer::query()->where('user_id', $organization->id)->firstOrFail();
        $this->assertSame('New Officer', $officer->name);
        $this->assertSame('Treasurer', $officer->position);
        $this->assertNotNull($officer->avatar_data);
        $this->assertSame('image/png', $officer->avatar_mime);
    }

    public function test_organization_image_urls_use_the_active_application_host(): void
    {
        $organization = $this->createUser('student_org');
        $organization->forceFill(['org_logo' => 'org_logos/logo.png'])->save();
        Storage::disk('public')->put('org_logos/logo.png', 'logo');

        $officer = new OrgOfficer(['avatar_path' => 'org_officer_avatars/officer.png']);
        URL::forceRootUrl('https://projectlink.example');
        URL::forceScheme('https');

        $this->assertSame(
            'https://projectlink.example/storage/org_logos/logo.png',
            $organization->fresh()->orgLogoUrl()
        );
        $this->assertSame(
            'https://projectlink.example/storage/org_officer_avatars/officer.png',
            $officer->avatarUrl()
        );
    }

    public function test_database_logo_stream_can_be_rendered_repeatedly_without_losing_bytes(): void
    {
        $image = $this->fakeImage();
        $bytes = $image->get();
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $bytes);
        rewind($stream);
        $organization = new User(['org_logo_data' => $stream, 'org_logo_mime' => 'image/png']);
        $expected = 'data:image/png;base64,'.base64_encode($bytes);

        $this->assertSame($expected, $organization->orgLogoUrl());
        $this->assertSame($expected, $organization->orgLogoUrl());
        $this->assertSame(0, ftell($stream));
        fclose($stream);
    }

    public function test_postgres_hex_logo_data_renders_original_image_bytes(): void
    {
        $image = $this->fakeImage();
        $bytes = $image->get();
        $organization = new User(['org_logo_data' => '\\x'.bin2hex($bytes), 'org_logo_mime' => 'image/png']);

        $this->assertSame('data:image/png;base64,'.base64_encode($bytes), $organization->orgLogoUrl());
    }

    private function createUser(string $role): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'Test '.$role,
            'email' => $role.'@example.test',
            'password' => bcrypt('password'),
            'role' => $role,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::findOrFail($id);
    }

    private function fakeImage(int $width = 300, int $height = 300): UploadedFile
    {
        $row = "\0".str_repeat("\0", $width * 4);
        $pixels = gzcompress(str_repeat($row, $height));
        $contents = "\x89PNG\r\n\x1a\n"
            .$this->pngChunk('IHDR', pack('NNCCCCC', $width, $height, 8, 6, 0, 0, 0))
            .$this->pngChunk('IDAT', $pixels)
            .$this->pngChunk('IEND', '');

        return UploadedFile::fake()->createWithContent('avatar.png', $contents);
    }

    private function pngChunk(string $type, string $data): string
    {
        $chunk = $type.$data;

        return pack('N', strlen($data)).$chunk.pack('N', crc32($chunk));
    }

    private function mockBackRedirect(): void
    {
        $this->mockRedirector('back', [302, [], false], new RedirectResponse('/'));
    }

    private function mockRouteRedirect(string $route, array $parameters): void
    {
        $this->mockRedirector('route', [$route, $parameters], new RedirectResponse('/student-org/about?tab=officers'));
    }

    private function mockRedirector(string $method, array $arguments, RedirectResponse $response): void
    {
        $response->setSession($this->app['session.store']);
        $redirector = \Mockery::mock(Redirector::class);
        $redirector->shouldReceive($method)
            ->once()
            ->with(...$arguments)
            ->andReturn($response);
        $this->app->instance('redirect', $redirector);
    }
}
