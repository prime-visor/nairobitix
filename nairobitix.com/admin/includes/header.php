<?php include_once '../includes/config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel | <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --sidebar-width: 260px;
        }
        body {
            background-color: #f4f7f6;
            display: flex;
            min-height: 100vh;
            flex-direction: column;
        }
        .admin-wrapper {
            display: flex;
            flex: 1;
        }
        .admin-sidebar {
            width: var(--sidebar-width);
            background: var(--secondary-color);
            color: #fff;
            padding: 2rem 0;
            position: fixed;
            height: 100vh;
            transition: 0.3s;
            z-index: 1000;
        }
        .admin-sidebar .logo {
            padding: 0 2rem 2rem;
            display: block;
            font-size: 1.5rem;
        }
        .admin-nav {
            list-style: none;
        }
        .admin-nav li a {
            display: flex;
            align-items: center;
            padding: 1rem 2rem;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            transition: 0.2s;
            gap: 15px;
        }
        .admin-nav li a:hover, .admin-nav li a.active {
            color: #fff;
            background: rgba(255,255,255,0.1);
            border-left: 4px solid var(--primary-color);
        }
        .admin-nav li a i {
            width: 20px;
        }
        .admin-main {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 2rem;
            transition: 0.3s;
        }
        .admin-header {
            background: #fff;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
            border-radius: 10px;
        }
        .mobile-toggle {
            display: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--secondary-color);
        }
        
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 999;
        }

        @media (max-width: 992px) {
            .admin-sidebar {
                left: calc(-1 * var(--sidebar-width));
            }
            .admin-sidebar.active {
                left: 0;
            }
            .admin-main {
                margin-left: 0;
                padding: 1rem;
            }
            .mobile-toggle {
                display: block;
            }
            .admin-header {
                padding: 0.8rem 1rem;
                position: sticky;
                top: 10px;
                z-index: 900;
                margin-bottom: 1.5rem;
            }
            .overlay.active {
                display: block;
            }
        }

        /* Table & Card Styles */
        .card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            padding: 1.5rem;
            overflow-x: auto;
            border: 1px solid #eee;
        }
        
        @media (max-width: 576px) {
            .admin-header .admin-date {
                display: none;
            }
            .section-title {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            .card {
                padding: 1rem;
            }
            td, th {
                padding: 0.75rem 0.5rem;
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <div class="overlay" id="overlay" onclick="toggleSidebar()"></div>
    <div class="admin-wrapper">
        <aside class="admin-sidebar" id="sidebar">
            <a href="<?php echo BASE_URL; ?>admin" class="logo" style="color: #fff; text-decoration: none;">Nairobi<span style="color: var(--primary-color);">Tix</span> Admin</a>
            <ul class="admin-nav">
                <li><a href="<?php echo BASE_URL; ?>admin" <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'class="active"' : ''; ?>><i class="fa fa-gauge"></i> Dashboard</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/events" <?php echo (basename($_SERVER['PHP_SELF']) == 'events.php' || basename($_SERVER['PHP_SELF']) == 'add-event.php' || basename($_SERVER['PHP_SELF']) == 'edit-event.php') ? 'class="active"' : ''; ?>><i class="fa fa-calendar-days"></i> Events</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/sales" <?php echo basename($_SERVER['PHP_SELF']) == 'sales.php' ? 'class="active"' : ''; ?>><i class="fa fa-ticket"></i> Sales</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/organizers" <?php echo basename($_SERVER['PHP_SELF']) == 'organizers.php' ? 'class="active"' : ''; ?>><i class="fa fa-id-badge"></i> Organizers</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/affiliates" <?php echo basename($_SERVER['PHP_SELF']) == 'affiliates.php' ? 'class="active"' : ''; ?>><i class="fa fa-users"></i> Affiliates</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/scanner" <?php echo basename($_SERVER['PHP_SELF']) == 'scanner.php' ? 'class="active"' : ''; ?>><i class="fa fa-qrcode"></i> Scan Tickets</a></li>
                <li style="margin-top: 2rem;"><a href="<?php echo BASE_URL; ?>" target="_blank"><i class="fa fa-eye"></i> View Site</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/logout"><i class="fa fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="admin-main">
            <header class="admin-header">
                <div class="mobile-toggle" onclick="toggleSidebar()">
                    <i class="fa fa-bars"></i>
                </div>
                <div class="admin-user">
                    <strong style="font-size: 1.1rem;">Admin Panel</strong>
                </div>
                <div class="admin-date">
                    <small style="font-weight: 600; color: var(--text-muted);"><?php echo date('l, M d, Y'); ?></small>
                </div>
            </header>

            <script>
                function toggleSidebar() {
                    document.getElementById('sidebar').classList.toggle('active');
                    document.getElementById('overlay').classList.toggle('active');
                }
            </script>
