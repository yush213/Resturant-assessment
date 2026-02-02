<?php
/**
 * Advanced Search Page
 * Provides advanced search functionality with multiple criteria
 */

session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Advanced Search';
include __DIR__ . '/../includes/header.php';

// Get search parameters
$name = sanitizeInput($_GET['name'] ?? '');
$category = sanitizeInput($_GET['category'] ?? '');
$min_price = sanitizeInput($_GET['min_price'] ?? '', 'float');
$max_price = sanitizeInput($_GET['max_price'] ?? '', 'float');
$description = sanitizeInput($_GET['description'] ?? '');

$results = [];
$has_search = false;

if ($_SERVER['REQUEST_METHOD'] === 'GET' && (!empty($name) || !empty($category) || $min_price !== false || $max_price !== false || !empty($description))) {
    $has_search = true;
    
    try {
        $pdo = getDBConnection();
        $sql = "SELECT * FROM menu_items WHERE is_available = 1";
        $params = [];
        
        if (!empty($name)) {
            $sql .= " AND name LIKE ?";
            $params[] = "%$name%";
        }
        
        if (!empty($category)) {
            $sql .= " AND category = ?";
            $params[] = $category;
        }
        
        if ($min_price !== false && $min_price !== '') {
            $sql .= " AND price >= ?";
            $params[] = $min_price;
        }
        
        if ($max_price !== false && $max_price !== '') {
            $sql .= " AND price <= ?";
            $params[] = $max_price;
        }
        
        if (!empty($description)) {
            $sql .= " AND description LIKE ?";
            $params[] = "%$description%";
        }
        
        $sql .= " ORDER BY name ASC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll();
        
        // Get categories for filter
        $stmt = $pdo->query("SELECT DISTINCT category FROM menu_items WHERE is_available = 1 ORDER BY category");
        $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        $results = [];
        $categories = [];
        error_log("Search error: " . $e->getMessage());
    }
} else {
    // Get categories for dropdown
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->query("SELECT DISTINCT category FROM menu_items WHERE is_available = 1 ORDER BY category");
        $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        $categories = [];
    }
}
?>

<div class="search-page">
    <h1>Advanced Search</h1>
    
    <form method="GET" action="search.php" class="advanced-search-form">
        <div class="form-row">
            <div class="form-group">
                <label for="name">Item Name:</label>
                <input type="text" id="name" name="name" value="<?php echo escape($name); ?>">
            </div>
            
            <div class="form-group">
                <label for="category">Category:</label>
                <select id="category" name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo escape($cat); ?>" 
                                <?php echo $category === $cat ? 'selected' : ''; ?>>
                            <?php echo escape($cat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="min_price">Min Price:</label>
                <input type="number" id="min_price" name="min_price" step="0.01" min="0" 
                       value="<?php echo $min_price !== false ? escape($min_price) : ''; ?>">
            </div>
            
            <div class="form-group">
                <label for="max_price">Max Price:</label>
                <input type="number" id="max_price" name="max_price" step="0.01" min="0" 
                       value="<?php echo $max_price !== false ? escape($max_price) : ''; ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label for="description">Description Keywords:</label>
            <input type="text" id="description" name="description" 
                   value="<?php echo escape($description); ?>">
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Search</button>
            <a href="search.php" class="btn btn-secondary">Clear</a>
        </div>
    </form>
    
    <?php if ($has_search): ?>
        <div class="search-results">
            <h2>Search Results (<?php echo count($results); ?> found)</h2>
            
            <?php if (empty($results)): ?>
                <div class="no-results">
                    <p>No items found matching your criteria.</p>
                </div>
            <?php else: ?>
                <div class="menu-grid">
                    <?php foreach ($results as $item): ?>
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
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
