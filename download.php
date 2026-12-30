<?php
require_once __DIR__ . '/db_connect.php';
start_secure_session();

$fname = isset($_GET['f']) ? safe_upload_filename((string) $_GET['f']) : '';
$token = isset($_GET['t']) ? trim((string) $_GET['t']) : '';

if ($fname === '') {
    http_response_code(400);
    exit('Invalid file request.');
}

$filePath = resolve_upload_file($fname);
if ($filePath === null) {
    http_response_code(404);
    exit('File not found.');
}

// Verify file belongs to an actual document and check authorization
$matches = $db->fetchAll(
    'SELECT id, user_id, share_token, file_json FROM documents WHERE file_json LIKE ?',
    array('%' . $fname . '%')
);

$authorized = false;
foreach ($matches as $doc) {
    $files = json_decode((string) $doc['file_json'], true);
    if (!is_array($files) || !in_array($fname, $files, true)) {
        continue;
    }
    if (is_admin()) {
        $authorized = true;
        break;
    }
    if (is_logged_in() && (int) $doc['user_id'] === current_user_id()) {
        $authorized = true;
        break;
    }
    if ($token !== '' && !empty($doc['share_token']) && hash_equals((string) $doc['share_token'], $token)) {
        $authorized = true;
        break;
    }
}

if (!$authorized) {
    http_response_code(is_logged_in() ? 403 : 401);
    exit('You are not authorized to download this file.');
}

$displayName = display_upload_name($fname);
// Remove characters that could break Content-Disposition headers
$downloadName = preg_replace('/[^A-Za-z0-9_\-\.\(\) ]+/', '_', basename($displayName));
if ($downloadName === '') {
    $downloadName = 'download';
}

$mime = detect_mime_type($filePath);
$size = filesize($filePath);

header('X-Content-Type-Options: nosniff');
header('Content-Type: ' . $mime);
header('Content-Length: ' . $size);
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Cache-Control: private, must-revalidate');

readfile($filePath);
exit;
