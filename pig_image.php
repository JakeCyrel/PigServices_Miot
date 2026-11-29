<?php

require_once __DIR__ . '/auth.php';

require_login();
$serviceId = (int) ($_GET['id'] ?? 0);
if ($serviceId < 1) {
    http_response_code(404);
    exit;
}

$statement = $pdo->prepare(
    "SELECT image_path
     FROM services
     WHERE id = ? AND service_type = 'breeding' AND is_active = 1
     LIMIT 1"
);
$statement->execute([$serviceId]);
$imageName = $statement->fetchColumn();
if (!is_string($imageName) || !preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $imageName, $matches)) {
    http_response_code(404);
    exit;
}

$storageDirectory = realpath(__DIR__ . '/storage/pigs');
$imagePath = $storageDirectory === false
    ? false
    : realpath($storageDirectory . DIRECTORY_SEPARATOR . $imageName);
if (
    $storageDirectory === false
    || $imagePath === false
    || strpos($imagePath, $storageDirectory . DIRECTORY_SEPARATOR) !== 0
    || !is_readable($imagePath)
) {
    http_response_code(404);
    exit;
}

$contentTypes = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
header('Content-Type: ' . $contentTypes[$matches[1]]);
header('Content-Length: ' . (string) filesize($imagePath));
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
readfile($imagePath);
