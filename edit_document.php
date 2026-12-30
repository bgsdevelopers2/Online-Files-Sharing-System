<?php
require_once __DIR__ . '/db_connect.php';
require_login(false);

$editId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($editId <= 0) {
    echo '<div class="alert alert-danger">Invalid document ID.</div>';
    return;
}

$doc = $db->fetchOne(
    'SELECT id, title, description, file_json, user_id FROM documents WHERE id = ? LIMIT 1',
    array($editId)
);

if (!$doc) {
    echo '<div class="alert alert-warning">Document not found.</div>';
    return;
}

if (!is_admin() && (int) $doc['user_id'] !== current_user_id()) {
    http_response_code(403);
    echo '<div class="alert alert-danger"><strong>Access Denied:</strong> You can only edit your own documents.</div>';
    return;
}

$docId = (int) $doc['id'];
$docTitle = (string) $doc['title'];
$docDescription = (string) $doc['description'];
$docFileJson = (string) $doc['file_json'];

include __DIR__ . '/new_document.php';
