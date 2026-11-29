<?php
require_once __DIR__ . '/auth.php';
$footerUser = current_user();
?>
<footer class="site-footer">
    <div class="shell footer-grid">
        <div class="footer-brand">
            <a class="brand" href="index.php#home"><span class="brand-mark">P</span> Pig Services</a>
            <p>Connecting farmers. Supporting healthier pigs.</p>
            <small>Developed for Bindoy, Negros Oriental.</small>
        </div>
        <div class="footer-column">
            <h3>Quick Links</h3>
            <a href="index.php#home">Home</a>
            <a href="site_page.php?page=about">About Us</a>
            <a href="site_page.php?page=services">Our Services</a>
            <a href="site_page.php?page=how-it-works">How It Works</a>
            <a href="map.php">Community map</a>
        </div>
        <div class="footer-column">
            <h3>Our Services</h3>
            <a href="site_page.php?page=services">Male Pig Breeding</a>
            <a href="site_page.php?page=services">Female Pig Breeding</a>
            <a href="site_page.php?page=services">Veterinary Services</a>
        </div>
        <div class="footer-column">
            <h3>Account</h3>
            <?php if ($footerUser): ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="profile.php">My profile</a>
                <a href="logout.php">Sign out</a>
            <?php else: ?>
                <a href="index.php?mode=login#access">Sign in</a>
                <a href="index.php?mode=register#access">Create account</a>
            <?php endif; ?>
            <h3 class="footer-subheading">User Support</h3>
            <a href="site_page.php?page=contact">Contact Us</a>
            <span>Bindoy, Negros Oriental</span>
            <a href="mailto:info@pigservices.local">info@pigservices.local</a>
            <a href="tel:+639171234567">+63 917 123 4567</a>
        </div>
    </div>
    <div class="shell footer-bottom">
        <span>&copy; 2026 Pig Services. All Rights Reserved.</span>
        <span><a href="site_page.php?page=privacy">Privacy Policy</a> · <a href="site_page.php?page=terms">Terms &amp; Conditions</a></span>
    </div>
</footer>
