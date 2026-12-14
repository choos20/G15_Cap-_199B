<?php

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$directory = getenv('PROJECTLINK_ANALYTICS_FIXTURES') ?: sys_get_temp_dir().'/projectlink-analytics';
$version = $_COOKIE['analytics_version'] ?? 'before';
$role = $_COOKIE['analytics_role'] ?? 'student_org';
if (preg_match('~^/fixtures/participant/(browse|saved|detail|applications)$~', $path, $participantMatch)) {
    $file = sys_get_temp_dir().'/projectlink-participant/'.$participantMatch[1].'.html';
    if (! is_file($file)) {
        http_response_code(404);
        echo 'Participant fixture unavailable.';
        return;
    }
    header('Content-Type: text/html; charset=UTF-8');
    readfile($file);
    return;
}
if (preg_match('~^/fixtures/submission/(proposal|edit|compliance|account|profile|calendar|attendance|scanner|review-(celp_secretary|coordinator|celp_head))$~', $path, $fixtureMatch)) {
    $fixtureFile = sys_get_temp_dir().'/projectlink-confirmation/submission-fixtures.json';
    $fixtures = is_file($fixtureFile) ? json_decode(file_get_contents($fixtureFile), true) : [];
    $name = $fixtureMatch[1];
    $html = str_starts_with($name, 'review-') ? ($fixtures['reviews'][$fixtureMatch[2]] ?? null) : ($fixtures[$name] ?? null);
    if ($html === null) {
        http_response_code(404);
        echo 'Submission fixture unavailable.';
        return;
    }
    header('Content-Type: text/html; charset=UTF-8');
    echo str_replace('http://127.0.0.1:8000', 'http://127.0.0.1:8021', $html);
    return;
}
if (preg_match('~^/fixtures/(before|after)/(empty-)?(celp_secretary|coordinator|celp_head|csa_director|student_org|college_department|participant)$~', $path, $match)) {
    $version = $match[1];
    $role = $match[3];
    setcookie('analytics_version', $version, ['path' => '/', 'samesite' => 'Lax']);
    setcookie('analytics_role', $role, ['path' => '/', 'samesite' => 'Lax']);
    header('Content-Type: text/html; charset=UTF-8');
    readfile($directory.'/'.$version.'-'.($match[2] ?? '').$role.'.html');

    return;
}
if ($path === '/session/activity') {
    header('Content-Type: application/json');
    echo '{"ok":true}';

    return;
}
if (! in_array($version, ['before', 'after']) || ! in_array($role, ['celp_secretary', 'coordinator', 'celp_head', 'csa_director', 'student_org', 'college_department', 'participant'])) {
    http_response_code(400);

    return;
}
$suffix = match ($path) {
    '/student-org/proposals' => 'proposals','/proposal-tracking' => 'tracking','/projects/all' => 'all','/projects/review','/projects/second-review','/projects/third-review','/projects/fourth-review' => 'queue',default => null
};
if ($suffix && is_file($directory.'/'.$version.'-'.$role.'-'.$suffix.'.html')) {
    header('Content-Type: text/html; charset=UTF-8');
    readfile($directory.'/'.$version.'-'.$role.'-'.$suffix.'.html');

    return;
}
$public = realpath(dirname(__DIR__, 2).'/public');
$asset = realpath($public.'/'.rawurldecode($path));
if ($asset && str_starts_with($asset, $public.DIRECTORY_SEPARATOR) && is_file($asset) && ! str_starts_with($path, '/storage/')) {
    return false;
}
http_response_code(404);
echo 'Local analytics fixture route unavailable.';
