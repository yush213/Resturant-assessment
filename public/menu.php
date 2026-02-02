<?php
/**
 * Menu Page
 * Displays all menu items with search and filter functionality
 */

session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Menu';
include __DIR__ . '/../includes/header.php';

// Handle add to cart
if (isset($_GET['add_to_cart']) && isLoggedIn()) {
    $item_id = (int)$_GET['add_to_cart'];
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    if (isset($_SESSION['cart'][$item_id])) {
        $_SESSION['cart'][$item_id]++;
    } else {
        $_SESSION['cart'][$item_id] = 1;
    }
    $_SESSION['success_message'] = 'Item added to cart!';
    header('Location: menu.php');
    exit;
}

// Get search and filter parameters
$search = sanitizeInput($_GET['search'] ?? '');
$category = sanitizeInput($_GET['category'] ?? '');
$sort = sanitizeInput($_GET['sort'] ?? 'name');

// Build query
try {
    $pdo = getDBConnection();
    $sql = "SELECT * FROM menu_items WHERE is_available = 1";
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND (name LIKE ? OR description LIKE ?)";
        $searchParam = "%$search%";
        $params[] = $searchParam;
        $params[] = $searchParam;
    }
    
    if (!empty($category)) {
        $sql .= " AND category = ?";
        $params[] = $category;
    }
    
    // Sorting
    $allowedSorts = ['name', 'price', 'category'];
    if (in_array($sort, $allowedSorts)) {
        $sql .= " ORDER BY $sort ASC";
    } else {
        $sql .= " ORDER BY name ASC";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $menu_items = $stmt->fetchAll();
    
    // Get unique categories for filter
    $stmt = $pdo->query("SELECT DISTINCT category FROM menu_items WHERE is_available = 1 ORDER BY category");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $menu_items = [];
    $categories = [];
    error_log("Error fetching menu items: " . $e->getMessage());
}
?>

<div class="menu-page">
    <h1>Our Menu</h1>
    
    <div class="search-filter-section">
        <form method="GET" action="menu.php" class="search-form">
            <div class="form-row">
                <div class="form-group">
                    <input type="text" 
                           id="search-input" 
                           name="search" 
                           placeholder="Search menu items..." 
                           value="<?php echo escape($search); ?>"
                           autocomplete="off">
                    <div id="search-suggestions" class="search-suggestions"></div>
                </div>
                <div class="form-group">
                    <select name="category" id="category-filter">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo escape($cat); ?>" 
                                    <?php echo $category === $cat ? 'selected' : ''; ?>>
                                <?php echo escape($cat); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <select name="sort">
                        <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Sort by Name</option>
                        <option value="price" <?php echo $sort === 'price' ? 'selected' : ''; ?>>Sort by Price</option>
                        <option value="category" <?php echo $sort === 'category' ? 'selected' : ''; ?>>Sort by Category</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Search</button>
            </div>
        </form>
    </div>
    
    <?php if (empty($menu_items)): ?>
        <div class="no-results">
            <p>No menu items found. Try adjusting your search criteria.</p>
        </div>
    <?php else: ?>
        <div class="menu-grid">
            <?php foreach ($menu_items as $item): ?>
                <div class="menu-card">
                    <div class="menu-card-header">
                        <h3><?php echo escape($item['name']); ?></h3>
                        <span class="price"><?php echo formatCurrency($item['price']); ?></span>
                    </div>
                    <p class="category"><?php echo escape($item['category']); ?></p>
                    <p class="description"><?php echo escape($item['description']); ?></p>
                    <?php if (isLoggedIn()): ?>
                        <form method="GET" action="menu.php" style="display: inline;">
                            <input type="hidden" name="add_to_cart" value="<?php echo $item['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-primary">Add to Cart</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <?php if (isLoggedIn() && isset($_SESSION['cart']) && count($_SESSION['cart']) > 0): ?>
        <div class="cart-summary">
            <a href="cart.php" class="btn btn-primary">View Cart (<?php echo array_sum($_SESSION['cart']); ?> items)</a>
        </div>
    <?php endif; ?>
</div>

<script>
// Ajax autocomplete search
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search-input');
    const suggestionsDiv = document.getElementById('search-suggestions');
    let searchTimeout;
    
    searchInput.addEventListener('input', function() {
        const query = this.value.trim();
        
        clearTimeout(searchTimeout);
        
        if (query.length < 2) {
            suggestionsDiv.innerHTML = '';
            suggestionsDiv.style.display = 'none';
            return;
        }
        
        searchTimeout = setTimeout(function() {
            fetch('ajax_search.php?q=' + encodeURIComponent(query))
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        let html = '<ul>';
                        data.forEach(item => {
                            html += `<li onclick="selectSuggestion('${item.name.replace(/'/g, "\\'")}')">${item.name} - ${item.category}</li>`;
                        });
                        html += '</ul>';
                        suggestionsDiv.innerHTML = html;
                        suggestionsDiv.style.display = 'block';
                    } else {
                        suggestionsDiv.innerHTML = '';
                        suggestionsDiv.style.display = 'none';
                    }
                })
                .catch(error => {
                    console.error('Search error:', error);
                });
        }, 300);
    });
    
    // Hide suggestions when clicking outside
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !suggestionsDiv.contains(e.target)) {
            suggestionsDiv.style.display = 'none';
        }
    });
});

function selectSuggestion(name) {
    document.getElementById('search-input').value = name;
    document.getElementById('search-suggestions').style.display = 'none';
    document.querySelector('.search-form').submit();
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
