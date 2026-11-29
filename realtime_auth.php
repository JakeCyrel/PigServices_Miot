<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/realtime.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

$user = current_user();
if (!$user || $user['role'] === 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Authentication required.']);
    exit;
}

$channel = (string) ($_POST['channel_name'] ?? '');
$socketId = (string) ($_POST['socket_id'] ?? '');
if (!preg_match('/\Aprivate-request-([1-9][0-9]*)\z/', $channel, $matches)
    || !preg_match('/\A[0-9]{1,20}\.[0-9]{1,20}\z/', $socketId)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid channel authorization request.']);
    exit;
}

$requestId = (int) $matches[1];
$statement = $pdo->prepare(
    'SELECT requests.id
     FROM requests
     JOIN services ON services.id = requests.service_id
     WHERE requests.id = ?
       AND (requests.female_owner_id = ? OR services.owner_id = ?)
     LIMIT 1'
);
$statement->execute([$requestId, $user['id'], $user['id']]);
if (!$statement->fetch()) {
    http_response_code(403);
    echo json_encode(['error' => 'You cannot access this conversation.']);
    exit;
}

$config = realtime_config();
if ($config === null) {
    http_response_code(503);
    echo json_encode(['error' => 'Real-time messaging is not configured.']);
    exit;
}

$auth = hash_hmac('sha256', $socketId . ':' . $channel, $config['secret']);
echo json_encode(['auth' => $config['key'] . ':' . $auth]);
