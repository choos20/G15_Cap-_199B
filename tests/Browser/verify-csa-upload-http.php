<?php

// Run against csa-upload-router.php with either "limited" or "configured".
// This sends real multipart requests through PHP, not UploadedFile test doubles.
$base = rtrim($argv[1] ?? '', '/');
$mode = $argv[2] ?? '';
$directory = $argv[3] ?? '';
if (! preg_match('~^http://127\.0\.0\.1:\d+$~', $base) || ! is_file($directory.'/fixture.json')) {
    throw new RuntimeException('Supply the loopback fixture server URL, mode, and fixture directory.');
}
function check(bool $condition, string $label): void
{
    if (! $condition) {
        throw new RuntimeException('FAIL: '.$label);
    }
    echo 'PASS: '.$label.PHP_EOL;
}
function request(string $path, ?array $fields = null): array
{
    global $base;
    $curl = curl_init($base.$path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Expect:']]);
    if ($fields !== null) {
        curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $fields]);
    }
    $body = curl_exec($curl);
    if ($body === false) {
        throw new RuntimeException(curl_error($curl));
    }
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);

    return [$status, json_decode($body, true) ?? $body];
}
function state(): array
{
    return request('/__fixture/state')[1];
}
function upload(string $action, array $files = []): array
{
    $state = state();
    $fields = ['edit_token' => $state['edit_token'], 'action' => $action];
    foreach ($files as $id => $file) {
        $fields['documents['.$id.']'] = new CURLFile($file, 'application/pdf', basename($file));
        $fields['selected_documents['.$id.']'] = basename($file);
    }

    return request('/projects/'.$state['project_id'].'/csa-compliance', $fields);
}
function pdf(string $name, int $size): string
{
    global $directory;
    $path = $directory.'/'.$name;
    file_put_contents($path, "%PDF-1.4\n".str_repeat(' ', max(0, $size - 16))."\n%%EOF\n");

    return $path;
}
$before = state();
echo json_encode(['web_runtime' => $before['runtime']], JSON_PRETTY_PRINT).PHP_EOL;
check($before['status'] === 'draft' && count($before['documents']) === 1, 'fixture starts with one saved PDF and an incomplete draft');
$small = pdf('small.pdf', 1024);
if ($mode === 'limited') {
    $large = pdf('allowed-three-mb.pdf', 3 * 1048576);
    foreach (['save', 'submit'] as $action) {
        [$status, $result] = upload($action, [17 => $large]);
        echo json_encode(['action' => $action, 'http_status' => $status, 'errors' => $result['errors'] ?? $result]).PHP_EOL;
        check($status === 422 && str_contains($result['errors']['documents.17'][0] ?? '', 'Fixture attendance list')
            && str_contains($result['errors']['documents.17'][0], 'server per-file limit (2M)'), $action.' maps the PHP size rejection to the real requirement title');
        check(state()['documents'] === $before['documents'] && state()['status'] === 'draft', $action.' failed replacement preserves original attachment and workflow');
    }
    [$status, $result] = upload('save', [17 => $small, 18 => $small, 19 => $small]);
    echo json_encode(['batch_http_status' => $status, 'errors' => $result['errors'] ?? $result]).PHP_EOL;
    check($status === 422 && isset($result['errors']['documents.19']) && isset($result['errors']['compliance']), 'PHP max_file_uploads truncation is detected by the selected-file manifest');
    [$status, $result] = upload('save', [17 => $large, 18 => $large, 19 => $large]);
    check($status === 413 && isset($result['errors']['compliance']), 'post_max_size returns a form-level error before CSRF or validation');
    check(state()['documents'] === $before['documents'] && state()['status'] === 'draft', 'all rejected requests preserve the original draft');
    exit;
}
check($mode === 'configured', 'configured profile selected');
check($before['runtime']['post_max_size'] === '160M' && $before['runtime']['max_file_uploads'] === '30', 'the actual web runtime loads the project upload profile');
[$status] = upload('save');
check($status === 200 && state()['status'] === 'draft', 'an incomplete draft saves successfully');
[$status, $result] = upload('submit');
check($status === 422 && count($result['errors']) === 2
    && str_contains($result['errors']['documents.18'][0] ?? '', 'Fixture program of activities')
    && str_contains($result['errors']['documents.19'][0] ?? '', 'Fixture medical certificate'), 'incomplete final submission lists every missing required title and counts the existing PDF');
[$status] = upload('save', [17 => pdf('too-large-six-mb.pdf', 6 * 1048576)]);
check($status === 422 && state()['documents'] === $before['documents'], 'the original 5 MB application rule rejects an oversized replacement and keeps the saved PDF');
[$status] = upload('save', [20 => $small]);
check($status === 200 && count(state()['documents']) === 2 && state()['status'] === 'draft', 'one small allowed file saves under its own requirement key');
[$status] = upload('save', [21 => $small, 22 => $small, 23 => $small]);
check($status === 200 && count(state()['documents']) === 5, 'several small files save together under three distinct requirement keys');
$batch = array_fill_keys(range(17, 46), $small);
[$status] = upload('save', $batch);
check($status === 200 && count(state()['documents']) === 30 && state()['status'] === 'draft', 'all 30 allowed files survive PHP multipart parsing and save together');
[$status] = upload('submit', [18 => pdf('new-program.pdf', 1024), 19 => pdf('new-certificate.pdf', 1024)]);
check($status === 200 && state()['status'] === 'submitted' && state()['state'] === 'submitted', 'a final submission combines existing attachments with two new uploads and advances to CSA review');
[$status, $html] = request('/proposal-tracking/'.$before['project_id'].'/csa-compliance?fixture_role=director');
check($status === 200 && str_contains($html, 'Approve CSA clearance'), 'CSA sees the approval action for the submitted package');
$review = ['edit_token' => state()['edit_token'], 'action' => 'clear'];
foreach (state()['documents'] as $document) {
    if ($document['requirement_id'] <= 19) {
        $review['decisions['.$document['id'].'][status]'] = 'accepted';
    }
}
[$status] = request('/projects/'.$before['project_id'].'/csa-compliance/review?fixture_role=director', $review);
check($status === 302 && state()['status'] === 'cleared', 'CSA can approve after accepting the required documents');
