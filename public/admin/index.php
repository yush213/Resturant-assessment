<?php
$pageTitle = 'Admin Dashboard';
require_once '../../includes/header.php';
require_once '../../config/db.php';

requireAdmin();

// Database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get Stats
// Total Revenue
$revenue_query = "SELECT SUM(total_amount) as total FROM orders WHERE status = 'completed'";
$revenue_result = $conn->query($revenue_query);
$total_revenue = $revenue_result->fetch_assoc()['total'] ?? 0;

// Total Orders
$orders_query = "SELECT COUNT(*) as total FROM orders";
$orders_result = $conn->query($orders_query);
$total_orders = $orders_result->fetch_assoc()['total'] ?? 0;

// Total Menu Items
$items_query = "SELECT COUNT(*) as total FROM menu_items";
$items_result = $conn->query($items_query);
$total_items = $items_result->fetch_assoc()['total'] ?? 0;

// Total Users
$users_query = "SELECT COUNT(*) as total FROM users";
$users_result = $conn->query($users_query);
$total_users = $users_result->fetch_assoc()['total'] ?? 0;
?>

<div class="admin-page">
    <div class="admin-section-header">
        <h2>Admin Dashboard</h2>
        <div class="admin-actions">
            <span class="user-welcome">Welcome, <strong><?php echo escape($_SESSION['username']); ?></strong></span>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="admin-dashboard-stats">
        <div class="stat-card revenue">
            <div class="stat-title">Total Revenue</div>
            <div class="stat-value"><?php echo formatCurrency($total_revenue); ?></div>
            <div class="stat-icon">💰</div>
        </div>
        
        <div class="stat-card orders">
            <div class="stat-title">Total Orders</div>
            <div class="stat-value"><?php echo $total_orders; ?></div>
            <div class="stat-icon">📦</div>
        </div>
        
        <div class="stat-card items">
            <div class="stat-title">Menu Items</div>
            <div class="stat-value"><?php echo $total_items; ?></div>
            <div class="stat-icon">🍔</div>
        </div>
        
        <div class="stat-card users">
            <div class="stat-title">Total Users</div>
            <div class="stat-value"><?php echo $total_users; ?></div>
            <div class="stat-icon">👥</div>
        </div>
    </div>

    <!-- Quick Actions -->
    <h3 class="mb-3">Quick Actions</h3>
    <div class="admin-grid-actions">
        <a href="menu_manage.php" class="admin-grid-action-card">
            <div style="font-size: 2rem;">🍔</div>
            <h3>Manage Menu</h3>
            <p>Add, edit, or remove menu items</p>
        </a>
        
        <a href="orders_manage.php" class="admin-grid-action-card">
            <div style="font-size: 2rem;">📋</div>
            <h3>Manage Orders</h3>
            <p>View and update order status</p>
        </a>
        
        <a href="users.php" class="admin-grid-action-card">
            <div style="font-size: 2rem;">👥</div>
            <h3>Manage Users</h3>
            <p>View users and manage roles</p>
        </a>
    </div>

</div>

<?php 
$conn->close();
require_once '../../includes/footer.php'; 
?>
