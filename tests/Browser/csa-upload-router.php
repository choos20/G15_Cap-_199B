<?php

use App\Http\Middleware\EnsureMfaVerified;
use App\Models\Project;
use App\Services\CsaComplianceService;
use App\Support\CsaUploadLimits;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Router for real multipart tests only. Serve with -t public and a disposable
// CSA_UPLOAD_FIXTURE_DIR produced by seed-csa-upload-fixture.php. Authentication
// and CSRF are simulated here; the real application routes/storage are exercised.
$directory = getenv('CSA_UPLOAD_FIXTURE_DIR');
if (PHP_SAPI !== 'cli-server' || ! in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true)
    || ! $directory || ! is_file($directory.'/fixture.json')) {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__, 2);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$static = realpath($root.'/public'.$path);
if ($path !== '/' && $static && is_file($static)
    && str_starts_with(str_replace('\\', '/', $static), str_replace('\\', '/', realpath($root.'/public')).'/')
    && pathinfo($static, PATHINFO_EXTENSION) !== 'php') {
    return false;
}

foreach (['APP_CONFIG_CACHE' => $directory.'/no-config.php', 'APP_ENV' => 'testing', 'APP_RUNNING_IN_CONSOLE' => 'true', 'APP_URL' => 'http://127.0.0.1:'.$_SERVER['SERVER_PORT'], 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $directory.'/database.sqlite', 'DB_URL' => '', 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'file', 'MAIL_MAILER' => 'array', 'QUEUE_CONNECTION' => 'sync'] as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $_SERVER[$key] = $value;
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$request = Request::capture();
$app->instance('request', $request);
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
config(['filesystems.disks.local.root' => $directory.'/uploads', 'session.files' => $directory.'/sessions',
    'logging.channels.single.path' => $directory.'/laravel.log']);
$fixture = json_decode(file_get_contents($directory.'/fixture.json'), true, flags: JSON_THROW_ON_ERROR);
$role = $_GET['fixture_role'] ?? ($_COOKIE['csa_fixture_role'] ?? 'owner');
if (isset($_GET['fixture_role'])) {
    setcookie('csa_fixture_role', $role, ['path' => '/', 'httponly' => true, 'samesite' => 'Strict']);
}
Auth::onceUsingId($role === 'director' ? $fixture['director_id'] : $fixture['owner_id']);
$app->instance(EnsureMfaVerified::class, new class
{
    public function handle($request, $next)
    {
        return $next($request);
    }
});
if ($path === '/__fixture/state') {
    $project = Project::findOrFail($fixture['project_id']);
    $submission = app(CsaComplianceService::class)->latest($project);
    header('Content-Type: application/json');
    echo json_encode([
        'runtime' => app(CsaUploadLimits::class)->diagnostics(),
        'server_pid' => getmypid(),
        'project_id' => $project->id, 'state' => $project->csa_state, 'status' => $submission->status,
        'edit_token' => $submission->edit_token,
        'documents' => $submission->currentDocuments()->get(['id', 'requirement_id', 'original_name', 'file_path', 'replaced_at'])->toArray(),
    ], JSON_THROW_ON_ERROR);
    exit;
}
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
