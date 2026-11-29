<?php

require_once __DIR__ . '/config.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function render_location_picker(string $prefix, array $selected = [], bool $allowExisting = false): void
{
    $levels = [
        'province' => ['Province / district', 'province_code'],
        'municipality' => ['Municipality / city', 'municipality_code'],
        'barangay' => ['Barangay', 'barangay_code'],
    ];
    ?>
    <div class="location-picker" data-location-picker data-location-prefix="<?= e($prefix) ?>" data-location-existing="<?= !empty($selected['barangay_code']) ? 'true' : 'false' ?>" data-location-allow-existing="<?= $allowExisting ? 'true' : 'false' ?>">
        <p class="location-help">Choose your province, municipality, and barangay. The map uses an approximate area pin.</p>
        <div class="location-fields">
            <?php foreach ($levels as $level => [$label, $key]): ?>
                <label><?= e($label) ?>
                    <select name="<?= e($prefix . '_' . $key) ?>" data-location-level="<?= e($level) ?>" data-selected="<?= e((string) ($selected[$key] ?? '')) ?>" required>
                        <option value="">Loading locations...</option>
                    </select>
                </label>
            <?php endforeach; ?>
        </div>
        <?php foreach (['province', 'municipality', 'barangay'] as $level): ?>
            <input type="hidden" name="<?= e($prefix . '_' . $level . '_name') ?>" data-location-name="<?= e($level) ?>" value="<?= e((string) ($selected[$level . '_name'] ?? '')) ?>">
        <?php endforeach; ?>
        <input type="hidden" name="<?= e($prefix . '_latitude') ?>" data-location-coordinate="latitude" value="<?= e((string) ($selected['latitude'] ?? '')) ?>">
        <input type="hidden" name="<?= e($prefix . '_longitude') ?>" data-location-coordinate="longitude" value="<?= e((string) ($selected['longitude'] ?? '')) ?>">
        <p class="location-status" data-location-status role="status" aria-live="polite">Loading the official location list…</p>
    </div>
    <?php
}

function location_from_post(array $source, string $prefix): ?array
{
    $location = [];
    foreach (['province', 'municipality', 'barangay'] as $level) {
        $code = trim((string) ($source[$prefix . '_' . $level . '_code'] ?? ''));
        $name = trim((string) ($source[$prefix . '_' . $level . '_name'] ?? ''));
        if (!preg_match('/^\d{8,10}$/', $code) || $name === '' || mb_strlen($name) > 100) {
            return null;
        }
        $location[$level . '_code'] = $code;
        $location[$level . '_name'] = $name;
    }

    $provinceCode = str_pad($location['province_code'], 10, '0', STR_PAD_LEFT);
    $municipalityCode = str_pad($location['municipality_code'], 10, '0', STR_PAD_LEFT);
    $barangayCode = str_pad($location['barangay_code'], 10, '0', STR_PAD_LEFT);
    if (substr($provinceCode, 0, 6) !== substr($municipalityCode, 0, 6)
        || substr($municipalityCode, 0, 7) !== substr($barangayCode, 0, 7)
        || substr($municipalityCode, 6, 3) === '000'
        || substr($barangayCode, 7, 3) === '000') {
        return null;
    }

    $latitude = $source[$prefix . '_latitude'] ?? null;
    $longitude = $source[$prefix . '_longitude'] ?? null;
    if (!is_numeric($latitude) || !is_numeric($longitude)) {
        return null;
    }

    $latitude = (float) $latitude;
    $longitude = (float) $longitude;
    if ($latitude < 4 || $latitude > 22 || $longitude < 115 || $longitude > 128) {
        return null;
    }

    $location['latitude'] = round($latitude, 2);
    $location['longitude'] = round($longitude, 2);
    $location['address'] = implode(', ', [
        $location['barangay_name'],
        $location['municipality_name'],
        $location['province_name'],
    ]);
    if (mb_strlen($location['address']) > 255) {
        return null;
    }

    return $location;
}

function render_errors(array $errors, string $heading = 'Please review the following'): void
{
    if (!$errors) {
        return;
    }

    echo '<div class="alert error" role="alert"><strong class="alert-heading">' . e($heading) . '</strong><ul class="alert-list">';
    foreach ($errors as $error) {
        echo '<li>' . e((string) $error) . '</li>';
    }
    echo '</ul></div>';
}

function render_back_link(string $fallbackUrl, string $label = 'Back'): void
{
    echo '<a class="button light small back-link" href="' . e($fallbackUrl) . '" data-back-link><span aria-hidden="true">&larr;</span> ' . e($label) . '</a>';
}

function render_error_page(int $status, string $heading, string $message, string $backUrl, string $backLabel): never
{
    http_response_code($status);
    ?><!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($heading) ?> | Pig Services</title>
        <link rel="stylesheet" href="assets/style.css">
    </head>
    <body>
        <header class="shell topbar">
            <a class="brand" href="index.php"><span class="brand-mark">P</span> Pig Services</a>
        </header>
        <main class="shell error-page">
            <section class="panel error-card" role="alert">
                <span class="eyebrow">We couldn’t complete that request</span>
                <h1><?= e($heading) ?></h1>
                <p><?= e($message) ?></p>
                <div class="error-actions">
                    <?php render_back_link($backUrl, $backLabel); ?>
                    <a class="button primary small" href="index.php">Go to home</a>
                </div>
            </section>
        </main>
        <?php require __DIR__ . '/footer.php'; ?>
        <script src="assets/app.js"></script>
    </body>
    </html><?php
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token(string $token): bool
{
    return isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect('index.php?mode=login#access');
    }
    return $user;
}

function require_role(string $role): array
{
    $user = require_login();
    if ($user['role'] !== $role) {
        redirect('dashboard.php');
    }
    return $user;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}
