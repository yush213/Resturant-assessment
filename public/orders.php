<?php
/**
 * Orders Page
 * Displays user's order history
 */

session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$pageTitle = 'My Orders';
include __DIR__ . '/../includes/header.php';

// Get user's orders
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $orders = $stmt->fetchAll();
    
    // Get order items for each order
    foreach ($orders as &$order) {
        $stmt = $pdo->prepare("
            SELECT oi.*, mi.name, mi.category 
            FROM order_items oi 
            JOIN menu_items mi ON oi.menu_item_id = mi.id 
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$order['id']]);
        $order['items'] = $stmt->fetchAll();
    }
    unset($order);
} catch (PDOException $e) {
    $orders = [];
    error_log("Error fetching orders: " . $e->getMessage());
}
?>

<div class="orders-page">
    <h1>My Orders</h1>
    
    <?php if (empty($orders)): ?>
        <div class="no-results">
            <p>You haven't placed any orders yet.</p>
            <a href="menu.php" class="btn btn-primary">Browse Menu</a>
        </div>
    <?php else: ?>
        <div class="orders-list">
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <h3>Order #<?php echo escape($order['order_number']); ?></h3>
                            <p class="order-date"><?php echo date('F j, Y g:i A', strtotime($order['order_date'])); ?></p>
                        </div>
                        <div class="order-status">
                            <span class="status-badge status-<?php echo strtolower($order['status']); ?>">
                                <?php echo escape(ucfirst($order['status'])); ?>
                            </span>
                            <div class="order-total"><?php echo formatCurrency($order['total_amount']); ?></div>
                        </div>
                    </div>
                    
                    <?php if (!empty($order['notes'])): ?>
                        <p class="order-notes"><strong>Notes:</strong> <?php echo escape($order['notes']); ?></p>
                    <?php endif; ?>
                    
                    <div class="order-items">
                        <h4>Items:</h4>
                        <table class="order-items-table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Quantity</th>
                                    <th>Price</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($order['items'] as $item): ?>
                                    <tr>
                                        <td><?php echo escape($item['name']); ?> <small>(<?php echo escape($item['category']); ?>)</small></td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td><?php echo formatCurrency($item['price']); ?></td>
                                        <td><?php echo formatCurrency($item['subtotal']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
