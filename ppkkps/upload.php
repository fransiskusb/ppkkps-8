<?php

session_start();

if (!isset($_SESSION['username']) || !isset($_SESSION['role'])) {
    sendJsonResponse(false, 'Session tidak valid.');
}

$employee_id = $_SESSION['username'];
$role = $_SESSION['role'];

// upload.php - Fix untuk single response
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 0);

$db_host = 'localhost';
$db_name = 'ppkn7254_smkppkkps';
$db_user = 'ppkn7254__adm1n_smk';
$db_pass = '050402Fb';
$uploadDir = __DIR__ . '/uploads';
$maxFileSize = 8 * 1024 * 1024;

function sendJsonResponse($success, $message = '', $data = []) {
    $response = array_merge(['success' => $success], $success ? $data : ['message' => $message]);
    
    // Clear any previous output
    if (ob_get_length()) ob_clean();
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Simple reverse geocoding function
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
    // Validasi method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJsonResponse(false, 'Hanya menerima POST.');
    }

    // Validasi file
    if (!isset($_FILES['photo']) || !is_uploaded_file($_FILES['photo']['tmp_name'])) {
        sendJsonResponse(false, 'Tidak ada file foto yang diunggah.');
    }

    $file = $_FILES['photo'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        sendJsonResponse(false, 'Error upload file: ' . $file['error']);
    }

    if ($file['size'] > $maxFileSize) {
        sendJsonResponse(false, 'File terlalu besar (maks 8 MB).');
    }

    // Debug: Log received data
    error_log("Upload started - Employee: " . ($_POST['employee_id'] ?? 'NULL'));
    error_log("Latitude: " . ($_POST['latitude'] ?? 'NULL'));
    error_log("Longitude: " . ($_POST['longitude'] ?? 'NULL'));

    // Process geolocation data - FIXED: Check for actual values
    $latitude = null;
    $longitude = null;
    $accuracy = null;

    if (isset($_POST['latitude']) && $_POST['latitude'] !== '' && $_POST['latitude'] !== 'null') {
        $latitude = floatval($_POST['latitude']);
    }
    if (isset($_POST['longitude']) && $_POST['longitude'] !== '' && $_POST['longitude'] !== 'null') {
        $longitude = floatval($_POST['longitude']);
    }
    if (isset($_POST['accuracy']) && $_POST['accuracy'] !== '' && $_POST['accuracy'] !== 'null') {
        $accuracy = floatval($_POST['accuracy']);
    }

    error_log("Processed Lat: " . ($latitude ?? 'NULL') . ", Lng: " . ($longitude ?? 'NULL'));

    $location_address = null;
    if ($latitude && $longitude) {
        $location_address = getSimpleAddress($latitude, $longitude);
        error_log("Geocoded address: " . $location_address);
    }

    // Ensure upload directory
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Generate filename
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION) ?: 'jpg';
    $ext = preg_replace('/[^a-zA-Z0-9]/', '', $ext);
    $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $destPath = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        sendJsonResponse(false, 'Gagal memindahkan file ke server.');
    }

    // Process EXIF data
    $photo_datetime = null;
    if (function_exists('exif_read_data')) {
        try {
            $exif = @exif_read_data($destPath, 'IFD0');
            if ($exif && !empty($exif['DateTimeOriginal'])) {
                $photo_datetime = preg_replace('/^(\d{4}):(\d{2}):(\d{2})/', '$1-$2-$3', $exif['DateTimeOriginal']);
                $ts = strtotime($photo_datetime);
                if ($ts !== false) {
                    $photo_datetime = date('Y-m-d H:i:s', $ts);
                }
            }
        } catch (Exception $e) {
            // Ignore EXIF errors
        }
    }

    if (!$photo_datetime) {
        $photo_datetime = date('Y-m-d H:i:s');
        $used_server_time = 1;
    } else {
        $used_server_time = 0;
    }

    $client_ts = isset($_POST['client_ts']) ? $_POST['client_ts'] : null;

    // Database connection
    $dsn = "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4";
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    // Check if geolocation columns exist
    $stmt = $pdo->query("SHOW COLUMNS FROM attendance_photos LIKE 'latitude'");
    $has_geolocation = $stmt->rowCount() > 0;

    error_log("Geolocation columns exist: " . ($has_geolocation ? 'YES' : 'NO'));

    if ($has_geolocation && $latitude !== null && $longitude !== null) {
        // Insert dengan geolocation


$sql = "INSERT INTO attendance_photos 
        (employee_id, role, filename, filepath, photo_datetime, used_server_time, 
         client_timestamp, created_at, latitude, longitude, accuracy, location_address, location_country) 
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?)";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    $employee_id,
    $role,
    $filename,
    'uploads/' . $filename,
    $photo_datetime,
    $used_server_time,
    $client_ts,
    $latitude,
    $longitude,
    $accuracy,
    $location_address,
    'Indonesia'
]);


        error_log("Data saved WITH geolocation");
} else {
    // Insert tanpa geolocation
    $sql = "INSERT INTO attendance_photos 
            (employee_id, role, filename, filepath, photo_datetime, used_server_time, 
             client_timestamp, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $employee_id,
        $role,
        $filename,
        'uploads/' . $filename,
        $photo_datetime,
        $used_server_time,
        $client_ts
    ]);

    error_log("Data saved WITHOUT geolocation");
}

    $id = $pdo->lastInsertId();

    sendJsonResponse(true, '', [
        'id' => $id,
        'path' => 'uploads/' . $filename,
        'photo_datetime' => $photo_datetime,
        'filename' => $filename,
        'latitude' => $latitude,
        'longitude' => $longitude,
        'location_address' => $location_address,
        'accuracy' => $accuracy,
        'geolocation_saved' => ($has_geolocation && $latitude !== null && $longitude !== null)
    ]);

} catch (Exception $e) {
    error_log("Upload error: " . $e->getMessage());
    sendJsonResponse(false, 'Terjadi kesalahan sistem: ' . $e->getMessage());
}
?>