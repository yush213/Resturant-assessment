<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/functions.php';

// Determine base path for assets (handle both public/ and public/admin/ directories)
$base_path = '../';
if (strpos($_SERVER['PHP_SELF'], '/admin/') !== false) {
    $base_path = '../../';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? escape($pageTitle) : 'Restaurant Menu & Ordering System'; ?></title>
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/style.css">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="container">
                <div class="nav-brand">
                    <h1>🍽️ Restaurant Menu</h1>
                </div>
                <ul class="nav-menu">
                    <li><a href="<?php echo $base_path; ?>public/index.php">Home</a></li>
                    <li><a href="<?php echo $base_path; ?>public/menu.php">Menu</a></li>
                    <?php if (isLoggedIn()): ?>
                        <li><a href="<?php echo $base_path; ?>public/cart.php">🛒 Cart <?php if (!empty($_SESSION['cart'])): ?>(<?php echo count($_SESSION['cart']); ?>)<?php endif; ?></a></li>
                        <li><a href="<?php echo $base_path; ?>public/orders.php">My Orders</a></li>
                        <?php if (isAdmin()): ?>
                            <li><a href="<?php echo $base_path; ?>public/admin/index.php">Admin Dashboard</a></li>
                        <?php endif; ?>
                        <li><a href="<?php echo $base_path; ?>public/logout.php">Logout (<?php echo escape($_SESSION['username'] ?? 'User'); ?>)</a></li>
                    <?php else: ?>
                        <li><a href="<?php echo $base_path; ?>public/login.php">Login</a></li>
                        <li><a href="<?php echo $base_path; ?>public/register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>
    </header>
    <main class="container">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?php echo escape($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                <?php echo escape($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
            </div>
        <?php endif; ?>
