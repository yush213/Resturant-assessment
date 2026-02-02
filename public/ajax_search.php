<?php
/**
 * Ajax Search Endpoint
 * Returns JSON results for autocomplete search
 */

session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$query = sanitizeInput($_GET['q'] ?? '');

if (empty($query) || strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT name, category FROM menu_items WHERE is_available = 1 AND (name LIKE ? OR description LIKE ?) ORDER BY name LIMIT 10");
    $searchParam = "%$query%";
    $stmt->execute([$searchParam, $searchParam]);
    $results = $stmt->fetchAll();
    
    echo json_encode($results);
} catch (PDOException $e) {
    error_log("Ajax search error: " . $e->getMessage());
    echo json_encode([]);
}
