<?php include_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' | ' . SITE_NAME : SITE_NAME; ?></title>
    <meta name="description" content="<?php echo isset($meta_description) ? $meta_description : 'NairobiTix – Your Gateway to Events. Buy tickets for concerts, festivals, travel events, and tours.'; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?php echo BASE_URL; ?>assets/img/favicon.png">
    
    <!-- Canonical URL -->
    <?php
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['SERVER_PORT'] == 443 ? 'https://' : 'http://';
    $current_url = $protocol . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    $canonical_url = strtok($current_url, '?');
    ?>
    <link rel="canonical" href="<?php echo $canonical_url; ?>">
</head>
<body>
    <?php 
    // Show loader only on public pages (no one logged in)
    if (!isset($_SESSION['admin_logged_in']) && 
        !isset($_SESSION['organizer_logged_in']) && 
        !isset($_SESSION['affiliate_logged_in']) && 
        !isset($_SESSION['scanner_logged_in'])): 
    ?>
    <div id="page-loader" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: #fff; z-index: 9999; display: flex; align-items: center; justify-content: center; transition: opacity 0.3s ease-out;">
        <div class="loader-spinner" style="width: 40px; height: 40px; border: 3px solid #f3f3f3; border-top: 3px solid var(--primary-color); border-radius: 50%; animation: spin 0.6s linear infinite;"></div>
    </div>
    <style>
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
    <script>
        // Hide loader as soon as the basic DOM is ready for faster perceived performance
        window.addEventListener('DOMContentLoaded', () => {
            const loader = document.getElementById('page-loader');
            if (loader) {
                loader.style.opacity = '0';
                setTimeout(() => loader.remove(), 300);
            }
        });
    </script>
    <?php endif; ?>
    <header>
        <div class="container">
            <a href="<?php echo BASE_URL; ?>" class="logo">Nairobi<span>Tix</span></a>
            
            <div class="hamburger">
                <div class="line1"></div>
                <div class="line2"></div>
                <div class="line3"></div>
            </div>

            <ul class="nav-links">
                <li><a href="<?php echo BASE_URL; ?>">Home</a></li>
                <li><a href="<?php echo BASE_URL; ?>events">Events</a></li>
                <li><a href="<?php echo BASE_URL; ?>organizer/login">Organizers</a></li>
                <li><a href="<?php echo BASE_URL; ?>scanner/login">Scanners</a></li>
                <li><a href="<?php echo BASE_URL; ?>my-tickets">My Tickets</a></li>
                <li><a href="<?php echo BASE_URL; ?>affiliate/">Affiliates</a></li>
                <li><a href="<?php echo BASE_URL; ?>contact">Contact</a></li>
            </ul>
        </div>
    </header>
    <main>
