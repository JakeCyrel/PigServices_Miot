<?php

require_once __DIR__ . '/auth.php';
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Community map | Pig Services</title>
    <link rel="stylesheet" href="assets/style.css?v=20261129">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
</head>
<body>
<header class="shell topbar">
    <a class="brand" href="index.php"><span class="brand-mark">P</span> Pig Services</a>
    <nav class="nav">
        <?php render_back_link(current_user() ? 'dashboard.php' : 'index.php', 'Back'); ?>
        <?php if (current_user()): ?>
            <a class="button light small" href="dashboard.php">Dashboard</a>
            <a class="button light small" href="profile.php">My profile</a>
            <a class="button light small" href="logout.php">Sign out</a>
        <?php else: ?>
            <a class="button light small" href="index.php?mode=login#access">Sign in</a>
            <a class="button primary small" href="index.php?mode=register#access">Create account</a>
        <?php endif; ?>
    </nav>
</header>
<main class="shell map-page">
    <div class="page-heading">
        <div><span class="eyebrow">Community map</span><h1>Discover participating areas.</h1><p class="hero-copy">Each pin represents an approximate barangay area. Nearby areas may share a pin to avoid duplicates.</p></div>
        <span class="role-badge">Area-level locations only</span>
    </div>
    <section class="panel map-panel">
        <div id="community-map" role="application" aria-label="Map of approximate public Pig Services locations"></div>
        <p id="map-status" class="location-status" role="status" aria-live="polite">Loading public locations...</p>
        <button id="map-retry" class="button light small" type="button" hidden>Retry loading locations</button>
        <div class="map-attribution-note">Map tiles &copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap contributors</a>. Barangay reference data: <a href="https://github.com/faeldon/philippines-json-maps" target="_blank" rel="noopener noreferrer">philippines-json-maps</a> (MIT). Pins are approximate and shown only for accounts that opted in. No names, contact details, exact addresses, or exact coordinates are published.</div>
    </section>
</main>
<?php require __DIR__ . '/footer.php'; ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="assets/map.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
