<?php
ob_start();
require_once __DIR__ . '/admin_class.php';

$action = isset($_GET['action']) ? trim((string) $_GET['action']) : '';

$allowedActions = array(
    'login'       => array('method' => 'POST', 'csrf' => true),
    'register'    => array('method' => 'POST', 'csrf' => true),
    'logout'      => array('method' => 'ANY',  'csrf' => false),
    'save_user'   => array('method' => 'POST', 'csrf' => true),
    'update_user' => array('method' => 'POST', 'csrf' => true),
    'delete_user' => array('method' => 'POST', 'csrf' => true),
    'upload_file' => array('method' => 'POST', 'csrf' => true),
    'remove_file' => array('method' => 'POST', 'csrf' => true),
    'save_upload' => array('method' => 'POST', 'csrf' => true),
    'delete_file' => array('method' => 'POST', 'csrf' => true),
);

if (!array_key_exists($action, $allowedActions)) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('status' => 0, 'error' => 'Invalid action.'));
    ob_end_flush();
    exit;
}

$rule = $allowedActions[$action];
$method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';

if ($rule['method'] === 'POST' && $method !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('status' => 0, 'error' => 'Method not allowed.'));
    ob_end_flush();
    exit;
}

if ($rule['csrf'] && !verify_csrf_token()) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('status' => 0, 'error' => 'Invalid or missing CSRF token.'));
    ob_end_flush();
    exit;
}

try {
    $crud = new Action();
    $response = $crud->$action();
    if ($response !== null) {
        echo $response;
    }
} catch (Exception $ex) {
    error_log('AJAX action error [' . $action . ']: ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode(array('status' => 0, 'error' => 'An internal server error occurred.'));
}

ob_end_flush();
