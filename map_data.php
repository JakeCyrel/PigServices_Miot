<?php

require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');

$locations = [];
$addAccount = function (array $row) use (&$locations): void {
    $code = trim((string) ($row['barangay_code'] ?? ''));
    $latitude = (float) ($row['latitude'] ?? 0);
    $longitude = (float) ($row['longitude'] ?? 0);
    if ($code === '' || !is_numeric($row['latitude'] ?? null) || !is_numeric($row['longitude'] ?? null)
        || $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
        return;
    }

    if (!isset($locations[$code])) {
        $locations[$code] = [
            'code' => $code,
            'province' => (string) $row['province_name'],
            'municipality' => (string) $row['municipality_name'],
            'barangay' => (string) $row['barangay_name'],
            'latitude' => round($latitude, 2),
            'longitude' => round($longitude, 2),
            'accounts' => ['male_owner' => 0, 'female_owner' => 0, 'veterinarian' => 0],
            'service_listings' => 0,
        ];
    }
    if (isset($locations[$code]['accounts'][$row['role']])) {
        $locations[$code]['accounts'][$row['role']]++;
    }
};

$accounts = $pdo->query("SELECT barangay_code, province_name, municipality_name, barangay_name, latitude, longitude, role FROM users WHERE map_public = 1 AND role IN ('male_owner', 'female_owner', 'veterinarian') AND barangay_code IS NOT NULL AND latitude IS NOT NULL AND longitude IS NOT NULL")->fetchAll();
foreach ($accounts as $account) {
    $addAccount($account);
}

$services = $pdo->query("SELECT services.barangay_code, services.province_name, services.municipality_name, services.barangay_name, services.latitude, services.longitude FROM services JOIN users ON users.id = services.owner_id WHERE users.map_public = 1 AND services.is_active = 1 AND services.barangay_code IS NOT NULL AND services.latitude IS NOT NULL AND services.longitude IS NOT NULL")->fetchAll();
foreach ($services as $service) {
    $code = trim((string) ($service['barangay_code'] ?? ''));
    $latitude = (float) ($service['latitude'] ?? 0);
    $longitude = (float) ($service['longitude'] ?? 0);
    if ($code === '' || !is_numeric($service['latitude'] ?? null) || !is_numeric($service['longitude'] ?? null)
        || $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
        continue;
    }
    if (!isset($locations[$code])) {
        $locations[$code] = [
            'code' => $code,
            'province' => (string) $service['province_name'],
            'municipality' => (string) $service['municipality_name'],
            'barangay' => (string) $service['barangay_name'],
            'latitude' => round($latitude, 2),
            'longitude' => round($longitude, 2),
            'accounts' => ['male_owner' => 0, 'female_owner' => 0, 'veterinarian' => 0],
            'service_listings' => 0,
        ];
    }
    $locations[$code]['service_listings']++;
}

echo json_encode(
    ['locations' => array_values($locations)],
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);
