<?php
/**
 * Admin Menu Management Page
 * CRUD operations for menu items
 */

session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdmin();

$pageTitle = 'Manage Menu Items';
include __DIR__ . '/../../includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_message'] = 'Invalid security token.';
        header('Location: menu_manage.php');
        exit;
    }
    
    try {
        $pdo = getDBConnection();
        
        if (isset($_POST['add'])) {
            // Create new menu item
            $name = sanitizeInput($_POST['name']);
            $description = sanitizeInput($_POST['description']);
            $category = sanitizeInput($_POST['category']);
            $price = sanitizeInput($_POST['price'], 'float');
            $is_available = isset($_POST['is_available']) ? 1 : 0;
            
            if (empty($name) || empty($category) || $price === false) {
                $_SESSION['error_message'] = 'Please fill in all required fields.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO menu_items (name, description, category, price, is_available) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $description, $category, $price, $is_available]);
                $_SESSION['success_message'] = 'Menu item added successfully!';
            }
        } elseif (isset($_POST['update'])) {
            // Update menu item
            $id = (int)$_POST['id'];
            $name = sanitizeInput($_POST['name']);
            $description = sanitizeInput($_POST['description']);
            $category = sanitizeInput($_POST['category']);
            $price = sanitizeInput($_POST['price'], 'float');
            $is_available = isset($_POST['is_available']) ? 1 : 0;
            
            if (empty($name) || empty($category) || $price === false) {
                $_SESSION['error_message'] = 'Please fill in all required fields.';
            } else {
                $stmt = $pdo->prepare("UPDATE menu_items SET name = ?, description = ?, category = ?, price = ?, is_available = ? WHERE id = ?");
                $stmt->execute([$name, $description, $category, $price, $is_available, $id]);
                $_SESSION['success_message'] = 'Menu item updated successfully!';
            }
        } elseif (isset($_POST['delete'])) {
            // Delete menu item
            $id = (int)$_POST['id'];
            $stmt = $pdo->prepare("DELETE FROM menu_items WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success_message'] = 'Menu item deleted successfully!';
        }
        
        header('Location: menu_manage.php');
        exit;
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Operation failed. Please try again.';
        error_log("Menu management error: " . $e->getMessage());
        header('Location: menu_manage.php');
        exit;
    }
}

// Get all menu items
try {
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT * FROM menu_items ORDER BY category, name");
    $menu_items = $stmt->fetchAll();
    
    // Get unique categories
    $stmt = $pdo->query("SELECT DISTINCT category FROM menu_items ORDER BY category");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $menu_items = [];
    $categories = [];
    error_log("Error fetching menu items: " . $e->getMessage());
}

// Get item to edit
$edit_item = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    foreach ($menu_items as $item) {
        if ($item['id'] == $edit_id) {
            $edit_item = $item;
            break;
        }
    }
}
?>

<div class="admin-page">
    <h1>Manage Menu Items</h1>
    
    <div class="admin-actions">
        <button onclick="toggleAddForm()" class="btn btn-primary">Add New Menu Item</button>
    </div>
    
    <!-- Add/Edit Form -->
    <div id="item-form" class="form-container" style="display: <?php echo $edit_item ? 'block' : 'none'; ?>;">
        <h2><?php echo $edit_item ? 'Edit Menu Item' : 'Add New Menu Item'; ?></h2>
        <form method="POST" action="menu_manage.php">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <?php if ($edit_item): ?>
                <input type="hidden" name="id" value="<?php echo $edit_item['id']; ?>">
            <?php endif; ?>
            
            <div class="form-group">
                <label for="name">Name *:</label>
                <input type="text" id="name" name="name" required 
                       value="<?php echo escape($edit_item['name'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="description">Description:</label>
                <textarea id="description" name="description" rows="3"><?php echo escape($edit_item['description'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="category">Category *:</label>
                <input type="text" id="category" name="category" list="categories" required 
                       value="<?php echo escape($edit_item['category'] ?? ''); ?>">
                <datalist id="categories">
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo escape($cat); ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>
            
            <div class="form-group">
                <label for="price">Price *:</label>
                <input type="number" id="price" name="price" step="0.01" min="0" required 
                       value="<?php echo escape($edit_item['price'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label>
                    <input type="checkbox" name="is_available" value="1" 
                           <?php echo ($edit_item['is_available'] ?? 1) ? 'checked' : ''; ?>>
                    Available
                </label>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="<?php echo $edit_item ? 'update' : 'add'; ?>" class="btn btn-primary">
                    <?php echo $edit_item ? 'Update' : 'Add'; ?> Item
                </button>
                <a href="menu_manage.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
    
    <!-- Menu Items Table -->
    <div class="admin-table-container">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Available</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($menu_items)): ?>
                    <tr>
                        <td colspan="6">No menu items found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($menu_items as $item): ?>
                        <tr>
                            <td><?php echo $item['id']; ?></td>
                            <td><?php echo escape($item['name']); ?></td>
                            <td><?php echo escape($item['category']); ?></td>
                            <td><?php echo formatCurrency($item['price']); ?></td>
                            <td><?php echo $item['is_available'] ? 'Yes' : 'No'; ?></td>
                            <td class="action-buttons">
                                <a href="menu_manage.php?edit=<?php echo $item['id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                                <form method="POST" action="menu_manage.php" style="display: inline;" 
                                      onsubmit="return confirm('Are you sure you want to delete this item?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" name="delete" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function toggleAddForm() {
    const form = document.getElementById('item-form');
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
    if (form.style.display === 'block') {
        form.scrollIntoView({ behavior: 'smooth' });
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
