<?php
/**
 * Admin Orders Management Page
 * View and manage all orders
 */

session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pageTitle = 'Manage Orders';
include __DIR__ . '/../../includes/header.php';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_message'] = 'Invalid security token.';
        header('Location: orders_manage.php');
        exit;
    }
    
    if (isset($_POST['update_status'])) {
        $order_id = (int)$_POST['order_id'];
        $status = sanitizeInput($_POST['status']);
        $allowed_statuses = ['pending', 'confirmed', 'preparing', 'ready', 'completed', 'cancelled'];
        
        if (in_array($status, $allowed_statuses)) {
            try {
                $pdo = getDBConnection();
                $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
                $stmt->execute([$status, $order_id]);
                $_SESSION['success_message'] = 'Order status updated successfully!';
            } catch (PDOException $e) {
                $_SESSION['error_message'] = 'Failed to update order status.';
                error_log("Order update error: " . $e->getMessage());
            }
        }
    } elseif (isset($_POST['delete_order'])) {
        $order_id = (int)$_POST['order_id'];
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
            $stmt->execute([$order_id]);
            $_SESSION['success_message'] = 'Order deleted successfully!';
        } catch (PDOException $e) {
            $_SESSION['error_message'] = 'Failed to delete order.';
            error_log("Order delete error: " . $e->getMessage());
        }
    }
    
    header('Location: orders_manage.php');
    exit;
}

// Get filter parameters
$status_filter = sanitizeInput($_GET['status'] ?? '');
$search = sanitizeInput($_GET['search'] ?? '');

// Build query
try {
    $pdo = getDBConnection();
    $sql = "SELECT o.*, u.username, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE 1=1";
    $params = [];
    
    if (!empty($status_filter)) {
        $sql .= " AND o.status = ?";
        $params[] = $status_filter;
    }
    
    if (!empty($search)) {
        $sql .= " AND (o.order_number LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    
    $sql .= " ORDER BY o.order_date DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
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

<div class="admin-page">
    <h1>Manage Orders</h1>
    
    <!-- Filters -->
    <div class="admin-filters">
        <form method="GET" action="orders_manage.php" class="filter-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="status">Filter by Status:</label>
                    <select id="status" name="status">
                        <option value="">All Statuses</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="preparing" <?php echo $status_filter === 'preparing' ? 'selected' : ''; ?>>Preparing</option>
                        <option value="ready" <?php echo $status_filter === 'ready' ? 'selected' : ''; ?>>Ready</option>
                        <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="search">Search:</label>
                    <input type="text" id="search" name="search" placeholder="Order number, username, email..." 
                           value="<?php echo escape($search); ?>">
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="orders_manage.php" class="btn btn-secondary">Clear</a>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Orders List -->
    <div class="orders-list">
        <?php if (empty($orders)): ?>
            <div class="no-results">
                <p>No orders found.</p>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <h3>Order #<?php echo escape($order['order_number']); ?></h3>
                            <p class="order-date"><?php echo date('F j, Y g:i A', strtotime($order['order_date'])); ?></p>
                            <p><strong>Customer:</strong> <?php echo escape($order['username']); ?> (<?php echo escape($order['email']); ?>)</p>
                        </div>
                        <div class="order-status">
                            <form method="POST" action="orders_manage.php" style="display: inline-block;">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <select name="status" onchange="this.form.submit()">
                                    <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="confirmed" <?php echo $order['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                    <option value="preparing" <?php echo $order['status'] === 'preparing' ? 'selected' : ''; ?>>Preparing</option>
                                    <option value="ready" <?php echo $order['status'] === 'ready' ? 'selected' : ''; ?>>Ready</option>
                                    <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                                <input type="hidden" name="update_status" value="1">
                            </form>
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
                    
                    <div class="order-actions">
                        <form method="POST" action="orders_manage.php" style="display: inline;" 
                              onsubmit="return confirm('Are you sure you want to delete this order?');">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                            <button type="submit" name="delete_order" class="btn btn-sm btn-danger">Delete Order</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
