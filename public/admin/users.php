<?php
$pageTitle = 'Manage Users';
require_once '../../includes/header.php';
require_once '../../config/db.php';

requireAdmin();

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch all users
$sql = "SELECT * FROM users ORDER BY created_at DESC";
$result = $conn->query($sql);
?>

<div class="admin-page">
    <div class="admin-section-header">
        <h2>Manage Users</h2>
        <a href="../register.php" class="btn btn-primary btn-sm">Add New User</a>
    </div>
    
    <div class="admin-table-container">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo escape($row['username']); ?></td>
                            <td><?php echo escape($row['email']); ?></td>
                            <td>
                                <span class="role-badge role-<?php echo $row['role']; ?>">
                                    <?php echo ucfirst($row['role']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($row['created_at'])); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <?php if ($row['id'] != $_SESSION['user_id']): // Prevent deleting/changing self ?>
                                        <form action="user_actions.php" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                            <?php if ($row['role'] == 'admin'): ?>
                                                <input type="hidden" name="action" value="demote">
                                                <button type="submit" class="btn btn-secondary btn-sm" title="Demote to User">⬇️ User</button>
                                            <?php else: ?>
                                                <input type="hidden" name="action" value="promote">
                                                <button type="submit" class="btn btn-secondary btn-sm" title="Promote to Admin">⬆️ Admin</button>
                                            <?php endif; ?>
                                        </form>
                                        
                                        <form action="user_actions.php" method="POST" style="display:inline;" onsubmit="return confirm('Delete this user? This cannot be undone.');">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn btn-danger btn-sm" title="Delete User">🗑️</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">(You)</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center">No users found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php 
$conn->close();
require_once '../../includes/footer.php'; 
?>
