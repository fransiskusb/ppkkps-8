<?php
session_start();

header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 0);

function sendJsonResponse($success, $message = '', $data = []) {
    $response = array_merge(
        ['success' => $success],
        $success ? $data : ['message' => $message]
    );
    if (ob_get_length()) ob_clean();
    echo json_encode($response);
    exit;
}

if (!isset($_SESSION['username']) || !isset($_SESSION['role'])) {
    sendJsonResponse(false, 'Session tidak valid.');
}

$employee_id = $_SESSION['username'];
$role        = $_SESSION['role'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'Hanya menerima POST.');
}

$db_host = 'localhost';
$db_name = 'ppkn7254_smkppkkps';
$db_user = 'ppkn7254__adm1n_smk';
$db_pass = '050402Fb';

function getSimpleAddress($lat, $lng) {
    try {
        $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat=$lat&lon=$lng&zoom=16";
        $context = stream_context_create([
            'http' => [
                'header' => "User-Agent: AbsensiApp/1.0\r\n",
                'timeout' => 3
            ]
        ]);
        $response = file_get_contents($url, false, $context);
        $data = json_decode($response, true);
        return $data['display_name'] ?? "Lat: $lat, Lng: $lng";
    } catch (Exception $e) {
        return "Koordinat: $lat, $lng";
    }
}

try {

    $latitude  = isset($_POST['latitude']) ? floatval($_POST['latitude']) : null;
    $longitude = isset($_POST['longitude']) ? floatval($_POST['longitude']) : null;
    $accuracy  = isset($_POST['accuracy']) ? floatval($_POST['accuracy']) : null;
    $client_ts = $_POST['client_ts'] ?? null;
    $mode = $_POST['mode'] ?? 'OFFLINE';

    if (!$latitude || !$longitude) {
        sendJsonResponse(false, 'Lokasi belum tersedia.');
    }

    $photo_datetime   = date('Y-m-d H:i:s');
    $used_server_time = 1;

    $dsn = "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4";
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // Cek apakah kolom geolocation ada
    $stmt = $pdo->query("SHOW COLUMNS FROM attendance_photos LIKE 'latitude'");
    $has_geolocation = $stmt->rowCount() > 0;

 if ($has_geolocation) {

    // Ambil alamat dari koordinat
    $location_address = getSimpleAddress($latitude, $longitude);

$sql = "INSERT INTO attendance_photos 
        (employee_id, role, mode, filename, filepath, photo_datetime, used_server_time,
         client_timestamp, created_at, latitude, longitude, accuracy,
         location_address, location_country)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?)";

    $stmt = $pdo->prepare($sql);

$stmt->execute([
    $employee_id,
    $role,
    $mode,
    'absen_manual',
    'absen_manual',
    $photo_datetime,
    $used_server_time,
    $client_ts,
    $latitude,
    $longitude,
    $accuracy,
    $location_address,
    'Indonesia'
]);

} else {

$sql = "INSERT INTO attendance_photos 
        (employee_id, role, mode, filename, filepath, photo_datetime, used_server_time,
         client_timestamp, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";

    $stmt = $pdo->prepare($sql);

$stmt->execute([
    $employee_id,
    $role,
    $mode,
    'absen_manual',
    'absen_manual',
    $photo_datetime,
    $used_server_time,
    $client_ts
]);
}

    sendJsonResponse(true, '', [
        'datetime' => $photo_datetime
    ]);

} catch (Exception $e) {

    error_log("ABSEN ERROR: " . $e->getMessage());

    sendJsonResponse(false, 'Terjadi kesalahan sistem.');
}
?>