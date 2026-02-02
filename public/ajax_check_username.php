<?php
/**
 * Ajax Username Check Endpoint
 * Checks if username is available
 */

session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$username = sanitizeInput($_GET['username'] ?? '');

if (empty($username)) {
    echo json_encode(['exists' => false]);
    exit;
}

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $exists = $stmt->fetch() !== false;
    
    echo json_encode(['exists' => $exists]);
} catch (PDOException $e) {
    error_log("Username check error: " . $e->getMessage());
    echo json_encode(['exists' => false]);
}
