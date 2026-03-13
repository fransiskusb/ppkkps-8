<?php
session_start();
header('Content-Type: application/json');

// Cek session
if (!isset($_SESSION['logged_in']) || !isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$db_host = 'localhost';
$db_name = 'ppkn7254_smkppkkps';
$db_user = 'ppkn7254__adm1n_smk';
$db_pass = '050402Fb';

try {
    $dsn = "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4";
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // Get today's attendance for current user
    $username = $_SESSION['username'];
    $stmt = $pdo->prepare("
        SELECT photo_datetime, created_at, filename 
        FROM attendance_photos 
        WHERE employee_id = ? AND DATE(created_at) = CURDATE() 
        ORDER BY created_at DESC
    ");
    $stmt->execute([$username]);
    $attendance = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'data' => $attendance
    ]);

} catch (Exception $e) {
    error_log("Error in get_today_attendance.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>