<?php

$conn = new mysqli("localhost","ppkn7254__adm1n_smk","050402Fb","ppkn7254_smkppkkps");

if ($conn->connect_error) {
    die("Koneksi gagal");
}

$client = $_GET['client'];

# ambil nama klien
$nama = $conn->query("
SELECT nama_konseli
FROM clients
WHERE id='$client'
")->fetch_assoc();

# ambil riwayat konseling
$data = $conn->query("
SELECT 
clients.nama_konseli,
bookings.counselor_username,
bookings.booking_date,
bookings.start_time,
bookings.end_time,
konseling.kode_masalah,
konseling.permasalahan,
konseling.solusi
FROM konseling
JOIN bookings ON konseling.booking_id = bookings.id
JOIN clients ON bookings.client_id = clients.id
WHERE clients.id='$client'
ORDER BY bookings.booking_date DESC
");

?>

<!DOCTYPE html>
<html>
<head>

<title>Riwayat Konseling</title>

<style>

body{
font-family:Arial;
background:linear-gradient(#3b65a5,#1e3e73);
margin:0;
}

.header{
background:white;
text-align:center;
padding:25px;
}

.header img{
height:100px;
}

.container{
width:900px;
margin:40px auto;
background:white;
padding:30px;
border-radius:10px;
}

table{
width:100%;
border-collapse:collapse;
margin-top:20px;
}

th,td{
border:1px solid #ccc;
padding:8px;
text-align:left;
}

th{
background:#2f4f90;
color:white;
}

.footer{
text-align:center;
color:white;
padding:20px;
margin-top:40px;
}

.kembali{
margin-top:20px;
display:inline-block;
padding:10px 15px;
background:#2f4f90;
color:white;
text-decoration:none;
}

</style>

</head>

<body>

<div class="header">

<img src="images/logo.png">

<h2>Sistem Manajemen Konseling</h2>

<h3>Riwayat Konseling</h3>

</div>

<div class="container">

<h3>Riwayat Konseling Klien : <?=$nama['nama_konseli']?></h3>

<table>

<tr>
<th>Konselor</th>
<th>Tanggal</th>
<th>Jam</th>
<th>Kode Masalah</th>
<th>Permasalahan</th>
<th>Solusi</th>
</tr>

<?php
while($r=$data->fetch_assoc()){
?>

<tr>

<td><?=$r['counselor_username']?></td>

<td><?=$r['booking_date']?></td>

<td><?=$r['start_time']?> - <?=$r['end_time']?></td>

<td><?=$r['kode_masalah']?></td>

<td><?=$r['permasalahan']?></td>

<td><?=$r['solusi']?></td>

</tr>

<?php } ?>

</table>

<br>

<a class="kembali" href="konseling.php">Kembali</a>

</div>

<div class="footer">
2026 &copy; Powered by <strong>KONSULTIES</strong>
</div>

</body>
</html>