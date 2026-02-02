<?php
/**
 * Home Page
 * Displays welcome page and featured menu items
 */

session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Home';
include __DIR__ . '/../includes/header.php';

// Get featured menu items
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE is_available = 1 ORDER BY created_at DESC LIMIT 6");
    $stmt->execute();
    $featured_items = $stmt->fetchAll();
} catch (PDOException $e) {
    $featured_items = [];
    error_log("Error fetching featured items: " . $e->getMessage());
}
?>

<div class="hero-section">
    <h1>Welcome to Our Restaurant</h1>
    <p>Discover delicious meals and place your order online</p>
    <div class="hero-buttons">
        <a href="menu.php" class="btn btn-primary">View Menu</a>
        <?php if (isLoggedIn()): ?>
            <a href="orders.php" class="btn btn-secondary">My Orders</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-secondary">Login to Order</a>
        <?php endif; ?>
    </div>
</div>

<div class="featured-section">
    <h2>Featured Menu Items</h2>
    <div class="menu-grid">
        <?php foreach ($featured_items as $item): ?>
            <div class="menu-card">
                <div class="menu-card-header">
                    <h3><?php echo escape($item['name']); ?></h3>
                    <span class="price"><?php echo formatCurrency($item['price']); ?></span>
                </div>
                <p class="category"><?php echo escape($item['category']); ?></p>
                <p class="description"><?php echo escape($item['description']); ?></p>
                <?php if (isLoggedIn()): ?>
                    <a href="menu.php?add_to_cart=<?php echo $item['id']; ?>" class="btn btn-sm btn-primary">Add to Cart</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
