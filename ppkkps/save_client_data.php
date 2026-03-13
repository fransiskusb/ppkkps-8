<?php
session_start();   // WAJIB agar $_SESSION bisa dibaca

if (!isset($_SESSION['logged_in'])) {
    header("Location:index.html");
    exit();
}

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection details
$servername = "localhost"; // Replace with your server's name or IP if it's not localhost
$username = "ppkn7254__adm1n_smk"; // Replace with your database username
$password = "050402Fb"; // Replace with your database password
$dbname = "ppkn7254_smkppkkps"; // Replace with your database name

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Ambil username user login untuk audit
$created_by = isset($_SESSION['username']) ? $_SESSION['username'] : 'system';

// Ambil data dari POST
$no_induk = $_POST['no_induk'];
$nama_konseli = $_POST['nama_konseli'];
$no_ktp = $_POST['no_ktp'];
$tgl_lahir = $_POST['tgl_lahir'];
$agama = $_POST['agama'];
$alamat = $_POST['alamat'];
$handphone = $_POST['handphone'];
$pendidikan = $_POST['pendidikan'];
$pekerjaan = $_POST['pekerjaan'];
$tanggal_datang = $_POST['tanggal_datang'];
$lama_baru = $_POST['lama_baru'];
$nama_konselor = $_POST['nama_konselor'];


// =========================
// VALIDASI DUPLIKAT (WAJIB)
// =========================
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM clients WHERE nama_konseli = ? OR no_ktp = ?");
$stmt->bind_param("ss", $nama_konseli, $no_ktp);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if ($row['total'] > 0) {
    die("Nama atau KTP sudah terdaftar!");
}

$stmt->close();


// =========================
// INSERT DATA + AUDIT
// =========================
$stmt = $conn->prepare("INSERT INTO clients 
(no_induk, nama_konseli, no_ktp, tgl_lahir, agama, alamat, handphone, pendidikan, pekerjaan, tanggal_datang, lama_baru, nama_konselor, created_at, created_by)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)");

$stmt->bind_param(
    "sssssssssssss",
    $no_induk,
    $nama_konseli,
    $no_ktp,
    $tgl_lahir,
    $agama,
    $alamat,
    $handphone,
    $pendidikan,
    $pekerjaan,
    $tanggal_datang,
    $lama_baru,
    $nama_konselor,
    $created_by
);

if ($stmt->execute()) {
    header("Location: client.php?success=1");
    exit();
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>