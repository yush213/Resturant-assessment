<?php
require_once '../../includes/functions.php';
require_once '../../config/db.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        die("CSRF Token Verification Failed");
    }

    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $user_id = sanitizeInput($_POST['user_id'], 'int');
    $action = $_POST['action'];

    // Prevent modifying self
    if ($user_id == $_SESSION['user_id']) {
        $_SESSION['error_message'] = "You cannot modify your own account.";
        header('Location: users.php');
        exit;
    }

    if ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "User deleted successfully.";
        } else {
            $_SESSION['error_message'] = "Error deleting user: " . $conn->error;
        }
    } elseif ($action === 'promote') {
        $stmt = $conn->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "User promoted to Admin.";
        } else {
            $_SESSION['error_message'] = "Error promoting user.";
        }
    } elseif ($action === 'demote') {
        $stmt = $conn->prepare("UPDATE users SET role = 'user' WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = "User demoted to Standard User.";
        } else {
            $_SESSION['error_message'] = "Error demoting user.";
        }
    }

    $conn->close();
    header('Location: users.php');
    exit;
} else {
    header('Location: users.php');
    exit;
}
