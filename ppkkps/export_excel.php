<?php
error_reporting(E_ALL);
ini_set('display_errors',1);

session_start();

$servername = "localhost";
$username = "ppkn7254__adm1n_smk";
$password = "050402Fb";
$dbname = "ppkn7254_smkppkkps";

$conn = new mysqli($servername,$username,$password,$dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=laporan_absensi.xls");

$query = "SELECT 
u.username,
DATE(a.photo_datetime) as tanggal,
TIME(a.photo_datetime) as jam_absen,
a.mode,
COUNT(a.id) as jumlah_kehadiran
FROM attendance_photos a
LEFT JOIN users u ON a.employee_id = u.username
GROUP BY u.username, DATE(a.photo_datetime), a.mode
ORDER BY DATE(a.photo_datetime) DESC";

$rekap_query = "SELECT 
u.username,

COUNT(DISTINCT CASE WHEN a.mode='OFFLINE' THEN DATE(a.photo_datetime) END) 
AS hari_offline,

COUNT(DISTINCT CASE WHEN a.mode='ONLINE' THEN DATE(a.photo_datetime) END) 
AS hari_online,

COUNT(DISTINCT DATE(a.photo_datetime)) 
AS total_hari

FROM attendance_photos a
LEFT JOIN users u ON a.employee_id = u.username
GROUP BY u.username
ORDER BY total_hari DESC";

$rekap_result = $conn->query($rekap_query);
$result = $conn->query($query);

echo "<h2>Laporan Kehadiran Karyawan</h2>";

/* =======================
   TABEL REKAP KEHADIRAN
   ======================= */

echo "<h3>Rekap Kehadiran</h3>";

echo "<table border='1' style='border-collapse:collapse;font-family:Arial;font-size:12px;'>";

echo "<tr style='background:#d9d9d9;font-weight:bold;text-align:center'>
<th style='padding:6px'>No</th>
<th style='padding:6px'>User</th>
<th style='padding:6px'>Offline</th>
<th style='padding:6px'>Online</th>
<th style='padding:6px'>Total Hari</th>
</tr>";

$no=1;

while($r=$rekap_result->fetch_assoc()){
echo "<tr>
<td style='padding:6px;text-align:center'>".$no++."</td>
<td style='padding:6px'>".$r['username']."</td>
<td style='padding:6px;text-align:center'>".$r['hari_offline']."</td>
<td style='padding:6px;text-align:center'>".$r['hari_online']."</td>
<td style='padding:6px;text-align:center'><b>".$r['total_hari']."</b></td>
</tr>";
}

echo "</table>";

/* =======================
   TABEL DETAIL ABSENSI
   ======================= */

echo "<br><br><h3>Detail Absensi Harian</h3>";

echo "<table border='1' style='border-collapse:collapse;font-family:Arial;font-size:12px;'>";

echo "<tr style='background:#d9d9d9;font-weight:bold;text-align:center'>
<th style='padding:6px'>No</th>
<th style='padding:6px'>User</th>
<th style='padding:6px'>Tanggal</th>
<th style='padding:6px'>Jam Absen</th>
<th style='padding:6px'>Mode</th>
<th style='padding:6px'>Jumlah Kehadiran</th>
</tr>";

$no=1;

while($r=$result->fetch_assoc()){
echo "<tr>
<td style='padding:6px;text-align:center'>".$no++."</td>
<td style='padding:6px'>".$r['username']."</td>
<td style='padding:6px;text-align:center'>".$r['tanggal']."</td>
<td style='padding:6px;text-align:center'>".$r['jam_absen']."</td>
<td style='padding:6px;text-align:center'>".$r['mode']."</td>
<td style='padding:6px;text-align:center'>".$r['jumlah_kehadiran']."</td>
</tr>";
}

echo "</table>";

exit;
?>