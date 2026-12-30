<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/D1Client.php';

try {
    $client = new D1Client();
    if ($client->ping()) {
        http_response_code(200);
        echo json_encode(array(
            'status'   => 'ok',
            'database' => 'connected',
        ));
        exit;
    }
    throw new RuntimeException('D1 ping returned unexpected result.');
} catch (Exception $ex) {
    error_log('Health check failed: ' . $ex->getMessage());
    http_response_code(503);
    echo json_encode(array(
        'status'   => 'error',
        'database' => 'disconnected',
    ));
    exit;
}
