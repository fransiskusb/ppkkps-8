<?php
session_start();
header('Content-Type: application/json');

// Set response header to prevent caching
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

try {
    echo json_encode([
        'logged_in' => isset($_SESSION['logged_in']),
        'role' => $_SESSION['role'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'user_id' => $_SESSION['user_id'] ?? null
    ]);
} catch (Exception $e) {
    echo json_encode([
        'logged_in' => false,
        'role' => null,
        'username' => null,
        'user_id' => null,
        'error' => $e->getMessage()
    ]);
}
?>