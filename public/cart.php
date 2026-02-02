<?php
/**
 * Shopping Cart Page
 * Displays cart items and allows checkout
 */

session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$pageTitle = 'Shopping Cart';
include __DIR__ . '/../includes/header.php';

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_message'] = 'Invalid security token.';
        header('Location: cart.php');
        exit;
    }
    
    if (isset($_POST['update_cart'])) {
        foreach ($_POST['quantity'] as $item_id => $quantity) {
            $item_id = (int)$item_id;
            $quantity = (int)$quantity;
            if ($quantity > 0) {
                $_SESSION['cart'][$item_id] = $quantity;
            } else {
                unset($_SESSION['cart'][$item_id]);
            }
        }
        $_SESSION['success_message'] = 'Cart updated!';
    } elseif (isset($_POST['remove_item'])) {
        $item_id = (int)$_POST['item_id'];
        unset($_SESSION['cart'][$item_id]);
        $_SESSION['success_message'] = 'Item removed from cart!';
    } elseif (isset($_POST['checkout'])) {
        // Process checkout
        if (empty($_SESSION['cart'])) {
            $_SESSION['error_message'] = 'Your cart is empty.';
            header('Location: cart.php');
            exit;
        }
        
        try {
            $pdo = getDBConnection();
            $pdo->beginTransaction();
            
            // Calculate total
            $total = 0;
            $order_items_data = [];
            foreach ($_SESSION['cart'] as $item_id => $quantity) {
                $stmt = $pdo->prepare("SELECT id, price FROM menu_items WHERE id = ? AND is_available = 1");
                $stmt->execute([$item_id]);
                $item = $stmt->fetch();
                if ($item) {
                    $subtotal = $item['price'] * $quantity;
                    $total += $subtotal;
                    $order_items_data[] = [
                        'menu_item_id' => $item['id'],
                        'quantity' => $quantity,
                        'price' => $item['price'],
                        'subtotal' => $subtotal
                    ];
                }
            }
            
            // Create order
            $order_number = generateOrderNumber();
            $notes = sanitizeInput($_POST['notes'] ?? '');
            
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, order_number, total_amount, notes) VALUES (?, ?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $order_number, $total, $notes]);
            $order_id = $pdo->lastInsertId();
            
            // Add order items
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, menu_item_id, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?)");
            foreach ($order_items_data as $item_data) {
                $stmt->execute([
                    $order_id,
                    $item_data['menu_item_id'],
                    $item_data['quantity'],
                    $item_data['price'],
                    $item_data['subtotal']
                ]);
            }
            
            $pdo->commit();
            
            // Clear cart
            unset($_SESSION['cart']);
            $_SESSION['success_message'] = "Order placed successfully! Order #: $order_number";
            header('Location: orders.php');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error_message'] = 'Checkout failed. Please try again.';
            error_log("Checkout error: " . $e->getMessage());
        }
    }
    
    header('Location: cart.php');
    exit;
}

// Get cart items
$cart_items = [];
$cart_total = 0;

if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    try {
        $pdo = getDBConnection();
        foreach ($_SESSION['cart'] as $item_id => $quantity) {
            $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE id = ? AND is_available = 1");
            $stmt->execute([$item_id]);
            $item = $stmt->fetch();
            if ($item) {
                $item['cart_quantity'] = $quantity;
                $item['subtotal'] = $item['price'] * $quantity;
                $cart_items[] = $item;
                $cart_total += $item['subtotal'];
            }
        }
    } catch (PDOException $e) {
        error_log("Error fetching cart items: " . $e->getMessage());
    }
}
?>

<div class="cart-page">
    <h1>Shopping Cart</h1>
    
    <?php if (empty($cart_items)): ?>
        <div class="empty-cart">
            <p>Your cart is empty.</p>
            <a href="menu.php" class="btn btn-primary">Browse Menu</a>
        </div>
    <?php else: ?>
        <form method="POST" action="cart.php">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_items as $item): ?>
                        <tr>
                            <td>
                                <strong><?php echo escape($item['name']); ?></strong><br>
                                <small><?php echo escape($item['category']); ?></small>
                            </td>
                            <td><?php echo formatCurrency($item['price']); ?></td>
                            <td>
                                <input type="number" 
                                       name="quantity[<?php echo $item['id']; ?>]" 
                                       value="<?php echo $item['cart_quantity']; ?>" 
                                       min="1" 
                                       style="width: 60px;">
                            </td>
                            <td><?php echo formatCurrency($item['subtotal']); ?></td>
                            <td>
                                <form method="POST" action="cart.php" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" 
                                            name="remove_item" 
                                            value="1" 
                                            class="btn btn-sm btn-danger">
                                        Remove
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3"><strong>Total:</strong></td>
                        <td><strong><?php echo formatCurrency($cart_total); ?></strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
            
            <div class="cart-actions">
                <button type="submit" name="update_cart" class="btn btn-secondary">Update Cart</button>
            </div>
            
            <div class="checkout-section">
                <h2>Checkout</h2>
                <div class="form-group">
                    <label for="notes">Order Notes (optional):</label>
                    <textarea id="notes" name="notes" rows="3" placeholder="Special instructions..."></textarea>
                </div>
                <div class="checkout-total">
                    <strong>Total Amount: <?php echo formatCurrency($cart_total); ?></strong>
                </div>
                <button type="submit" name="checkout" class="btn btn-primary btn-large">Place Order</button>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
