<?php

require_once __DIR__ . '/auth.php';

$admin = require_role('admin');
$errors = [];
$editingUser = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_user') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $editingUser = [
            'id' => $userId,
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'location' => location_from_post($_POST, 'account'),
        ];
        foreach (['province_code', 'province_name', 'municipality_code', 'municipality_name', 'barangay_code', 'barangay_name', 'latitude', 'longitude'] as $locationField) {
            $editingUser[$locationField] = (string) ($_POST['account_' . $locationField] ?? '');
        }

        if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
            $errors[] = 'Your session expired. Refresh the page and try again.';
        } elseif ($userId < 1) {
            $errors[] = 'The selected account could not be found.';
        } elseif ($editingUser['full_name'] === '' || $editingUser['email'] === '' || $editingUser['phone'] === '' || !$editingUser['location']) {
            $errors[] = 'Complete all user details before saving.';
        } elseif (!filter_var($editingUser['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        } elseif (
            mb_strlen($editingUser['full_name']) > 120
            || mb_strlen($editingUser['email']) > 160
            || mb_strlen($editingUser['phone']) > 30
            || mb_strlen($editingUser['location']['address']) > 255
        ) {
            $errors[] = 'One or more user details exceed the allowed length.';
        } else {
            $accountCheck = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role <> 'admin' LIMIT 1");
            $accountCheck->execute([$userId]);

            if (!$accountCheck->fetch()) {
                $errors[] = 'The selected account could not be found.';
                $editingUser = null;
            } else {
                $emailCheck = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
                $emailCheck->execute([$editingUser['email'], $userId]);

                if ($emailCheck->fetch()) {
                    $errors[] = 'That email address is already in use.';
                } else {
                    $location = $editingUser['location'];
                    $statement = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, phone = ?, address = ?, province_code = ?, province_name = ?, municipality_code = ?, municipality_name = ?, barangay_code = ?, barangay_name = ?, latitude = ?, longitude = ? WHERE id = ? AND role <> \'admin\'');
                    $statement->execute([
                        $editingUser['full_name'],
                        $editingUser['email'],
                        $editingUser['phone'],
                        $location['address'],
                        $location['province_code'],
                        $location['province_name'],
                        $location['municipality_code'],
                        $location['municipality_name'],
                        $location['barangay_code'],
                        $location['barangay_name'],
                        $location['latitude'],
                        $location['longitude'],
                        $userId,
                    ]);
                    flash('success', 'User details updated successfully.');
                    redirect('admin_dashboard.php');
                }
            }
        }
    }
} elseif (isset($_GET['edit'])) {
    $userId = (int) $_GET['edit'];
    $statement = $pdo->prepare("SELECT id, full_name, email, phone, address, province_code, province_name, municipality_code, municipality_name, barangay_code, barangay_name, latitude, longitude FROM users WHERE id = ? AND role <> 'admin' LIMIT 1");
    $statement->execute([$userId]);
    $editingUser = $statement->fetch() ?: null;

    if (!$editingUser) {
        $errors[] = 'The selected account could not be found.';
    }
}

$flash = take_flash();
$users = $pdo->query("SELECT id, full_name, email, phone, address, role, created_at FROM users WHERE role <> 'admin' ORDER BY created_at DESC")->fetchAll();
$totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role <> 'admin'")->fetchColumn();
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administration | Pig Services</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="shell topbar">
    <a class="brand" href="admin_dashboard.php"><span class="brand-mark">P</span> Pig Services</a>
    <nav class="nav"><span><?= e($admin['full_name']) ?> · Administrator</span><a class="button light small" href="map.php">Community map</a><a class="button light small" href="logout.php">Sign out</a></nav>
</header>
<main class="shell dashboard-page">
    <div class="page-heading">
        <div><span class="eyebrow">Administration center</span><h1>User management dashboard.</h1><p class="hero-copy">View registered accounts and keep user information organized.</p></div>
        <span class="role-badge">Administrator</span>
    </div>
    <?php if ($flash): ?><div class="alert <?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <?php render_errors($errors); ?>
    <?php if ($editingUser): ?>
        <section class="panel admin-section" id="edit-user">
            <div class="section-heading"><div><span class="eyebrow">User account</span><h2>Edit user details</h2></div><a class="button light small" href="admin_dashboard.php">Cancel</a></div>
            <p>Update contact information for <?= e($editingUser['full_name']) ?>. Account type and password are not changed here.</p>
            <form class="form-grid" method="post" action="admin_dashboard.php#edit-user">
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="user_id" value="<?= (int) $editingUser['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <label>Full name<input name="full_name" maxlength="120" value="<?= e($editingUser['full_name']) ?>" required autocomplete="name"></label>
                <label>Email address<input type="email" name="email" maxlength="160" value="<?= e($editingUser['email']) ?>" required autocomplete="email"></label>
                <label>Phone number<input name="phone" maxlength="30" value="<?= e($editingUser['phone']) ?>" required autocomplete="tel"></label>
                <?php render_location_picker('account', $editingUser); ?>
                <button class="button primary" type="submit">Save user details</button>
            </form>
        </section>
    <?php endif; ?>
    <div class="stats">
        <div class="stat"><small>Registered users</small><strong><?= $totalUsers ?></strong></div>
        <div class="stat"><small>Account access</small><strong>Immediate</strong></div>
        <div class="stat"><small>Approval required</small><strong>No</strong></div>
    </div>
    <section class="panel admin-section">
        <div class="section-heading"><div><span class="eyebrow">User directory</span><h2>Registered accounts</h2></div><span class="tag"><?= $totalUsers ?> users</span></div>
        <?php if ($users): ?>
            <div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Address</th><th>Account type</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach ($users as $account): ?><tr><td><?= e($account['full_name']) ?></td><td><?= e($account['email']) ?></td><td><?= e($account['phone']) ?></td><td><?= e($account['address']) ?></td><td><?= e(str_replace('_', ' ', $account['role'])) ?></td><td><span class="status approved">Active</span></td><td><a class="button light small" href="admin_dashboard.php?edit=<?= (int) $account['id'] ?>#edit-user">Edit details</a></td></tr><?php endforeach; ?></tbody></table></div>
        <?php else: ?><p class="empty-state">No user accounts have been created yet.</p><?php endif; ?>
    </section>
    <section class="panel admin-section admin-summary"><div><span class="eyebrow">Access control</span><h2>Accounts are available immediately.</h2><p>Pig owners, female owners, and veterinary service providers can sign in as soon as they create an account. No administrator approval is needed.</p></div></section>
    </main>
    <?php require __DIR__ . '/footer.php'; ?>
    <script src="assets/location.js"></script>
</body>
</html>
