<?php

require_once __DIR__ . '/config.php';

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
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
