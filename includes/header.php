<?php
if (!isset($conn)) {
    require_once 'config.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? e($page_title) . ' - ' . SITE_NAME : SITE_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        .navbar {
            position: sticky !important;
            top: 0 !important;
            z-index: 1000 !important;
            padding: 0.75rem 0 !important;
            background: rgba(30, 41, 59, 0.92) !important; /* blue-gray tone */
            backdrop-filter: blur(12px) !important;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2) !important;
            border-bottom: 1px solid rgba(255,255,255,0.08) !important;
        }
        .navbar .container {
            max-width: 1200px !important;
            margin: 0 auto !important;
            padding: 0 20px !important;
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            width: 100% !important;
        }
        .nav-brand a {
            font-size: 1.5rem !important;
            font-weight: 700 !important;
            color: #F5B042 !important; /* warm gold accent */
            text-decoration: none !important;
            transition: color 0.2s !important;
        }
        .nav-brand a:hover {
            color: #E6A017 !important;
        }
        .nav-menu {
            display: flex !important;
            gap: 2rem !important;
            align-items: center !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        /* Primary links */
        .nav-menu a:not(.btn-primary):not(.btn-logout) {
            font-weight: 500 !important;
            font-size: 1rem !important;
            color: #e2e8f0 !important;
            text-decoration: none !important;
            transition: all 0.2s !important;
            position: relative !important;
            padding: 0.25rem 0 !important;
        }
        /* Secondary links (Login) */
        .nav-menu a.secondary-link {
            font-size: 0.9rem !important;
            font-weight: 500 !important;
        }
        .nav-menu a:not(.btn-primary):not(.btn-logout)::after {
            content: '' !important;
            position: absolute !important;
            bottom: -2px !important;
            left: 0 !important;
            width: 0 !important;
            height: 2px !important;
            background: #F5B042 !important;
            transition: width 0.25s ease !important;
        }
        .nav-menu a:not(.btn-primary):not(.btn-logout):hover::after {
            width: 100% !important;
        }
        .nav-menu a:not(.btn-primary):not(.btn-logout):hover {
            color: #F5B042 !important;
        }
        .btn-primary {
            background: #F5B042 !important;
            color: #1e293b !important;
            padding: 0.5rem 1.2rem !important;
            border-radius: 2rem !important;
            font-weight: 600 !important;
            font-size: 0.9rem !important;
            transition: all 0.2s !important;
            border: none !important;
        }
        .btn-primary:hover {
            background: #E6A017 !important;
            transform: translateY(-2px) !important;
            box-shadow: 0 4px 12px rgba(245,176,66,0.3) !important;
        }
        .btn-logout {
            background: #ef4444 !important;
            color: white !important;
            padding: 0.5rem 1.2rem !important;
            border-radius: 2rem !important;
            font-weight: 600 !important;
            font-size: 0.9rem !important;
            transition: all 0.2s !important;
        }
        .btn-logout:hover {
            background: #dc2626 !important;
            transform: translateY(-2px) !important;
        }
        .mobile-menu-btn {
            display: none !important;
            font-size: 1.5rem !important;
            cursor: pointer !important;
            color: #e2e8f0 !important;
        }
        @media (max-width: 768px) {
            .nav-menu {
                display: none !important;
                flex-direction: column !important;
                position: absolute !important;
                top: 100% !important;
                left: 0 !important;
                right: 0 !important;
                background: rgba(30, 41, 59, 0.96) !important;
                backdrop-filter: blur(12px) !important;
                padding: 1rem !important;
                gap: 1rem !important;
                box-shadow: 0 4px 10px rgba(0,0,0,0.2) !important;
                border-top: 1px solid rgba(255,255,255,0.1) !important;
                z-index: 1000 !important;
            }
            .nav-menu.active {
                display: flex !important;
            }
            .mobile-menu-btn {
                display: block !important;
            }
            .btn-primary, .btn-logout {
                width: 100% !important;
                text-align: center !important;
            }
            .nav-menu a.secondary-link {
                font-size: 1rem !important;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <a href="<?php echo BASE_URL; ?>index.php"><?php echo SITE_NAME; ?></a>
            </div>
            <div class="nav-menu" id="navMenu">
                <a href="<?php echo BASE_URL; ?>index.php">Home</a>
                <a href="<?php echo BASE_URL; ?>about.php">About</a>
                <a href="<?php echo BASE_URL; ?>guidelines.php">Guidelines</a>
                <?php if (isLoggedIn()): ?>
                    <a href="<?php echo BASE_URL; ?>dashboard.php">Dashboard</a>
                    <?php if (isAdmin()): ?>
                        <a href="<?php echo BASE_URL; ?>admin/dashboard.php">Admin Panel</a>
                    <?php endif; ?>
                    <a href="<?php echo BASE_URL; ?>post_report.php" class="btn-primary">Post Report</a>
                    <a href="<?php echo BASE_URL; ?>logout.php" class="btn-logout">Logout</a>
                <?php else: ?>
                    <a href="<?php echo BASE_URL; ?>login.php" class="secondary-link">Login</a>
                    <a href="<?php echo BASE_URL; ?>register.php" class="btn-primary">Register</a>
                <?php endif; ?>
            </div>
            <div class="mobile-menu-btn" id="mobileMenuBtn">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </nav>

    <script>
        const mobileBtn = document.getElementById('mobileMenuBtn');
        const navMenu = document.getElementById('navMenu');
        if (mobileBtn && navMenu) {
            mobileBtn.addEventListener('click', () => {
                navMenu.classList.toggle('active');
            });
            const links = navMenu.querySelectorAll('a');
            links.forEach(link => {
                link.addEventListener('click', () => {
                    navMenu.classList.remove('active');
                });
            });
        }
    </script>

    <main>
        <div class="container">