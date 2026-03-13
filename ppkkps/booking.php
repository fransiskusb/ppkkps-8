<?php
$conn = new mysqli("localhost","ppkn7254__adm1n_smk","050402Fb","ppkn7254_smkppkkps");


if ($conn->connect_error) {
    die("Koneksi gagal");
}

$error="";

$client_input="";
$konselor_input="";
$tanggal_input=date("Y-m-d");
$mulai_input="";
$selesai_input="";
$metode_input="Offline";
$edit_id="";
$batal_id = isset($_GET['batal']) ? $_GET['batal'] : "";

# MODE EDIT
if(isset($_GET['edit'])){
$edit_id=$_GET['edit'];

$q_edit=$conn->query("
SELECT bookings.*,clients.nama_konseli
FROM bookings
LEFT JOIN clients ON bookings.client_id=clients.id
WHERE bookings.id='$edit_id'
");

if($q_edit->num_rows>0){

$d=$q_edit->fetch_assoc();

$client_input=$d['nama_konseli'];
$konselor_input=$d['counselor_username'];
$tanggal_input=$d['booking_date'];
$mulai_input=$d['start_time'];
$selesai_input=$d['end_time'];
$metode_input=$d['metode'];

}

}

# TAMBAH / EDIT BOOKING
if(isset($_POST['tambah'])){

$edit_id=$_POST['id'];

$client_input=$_POST['client_nama'];
$konselor_input=$_POST['konselor'];
$tanggal_input=$_POST['tanggal'];
$mulai_input=$_POST['jam_mulai'];
$selesai_input=$_POST['jam_selesai'];
$metode_input=$_POST['metode'];

$nama_client=$client_input;
$konselor=$konselor_input;
$tanggal=$tanggal_input;
$mulai=$mulai_input;
$selesai=$selesai_input;
$metode=$metode_input;

# CEK KLIEN
$q_client=$conn->query("SELECT id FROM clients WHERE nama_konseli='$nama_client'");

if($q_client->num_rows==0){
$error="Nama klien tidak ditemukan";
}

# CEK KONSELOR
$q_konselor=$conn->query("SELECT username FROM users WHERE username='$konselor' AND role='konselor'");

if(!$error && $q_konselor->num_rows==0){
$error="Nama konselor tidak ditemukan";
}

# SIMPAN
if(!$error){

$c=$q_client->fetch_assoc();
$client_id=$c['id'];

if($edit_id==""){

$conn->query("INSERT INTO bookings
(client_id,counselor_username,booking_date,metode,start_time,end_time)
VALUES
('$client_id','$konselor','$tanggal','$metode','$mulai','$selesai')");

}else{

$conn->query("UPDATE bookings SET
client_id='$client_id',
counselor_username='$konselor',
booking_date='$tanggal',
metode='$metode',
start_time='$mulai',
end_time='$selesai'
WHERE id='$edit_id'");

}

header("Location: booking.php");
exit;

}

}

# HAPUS
if(isset($_GET['hapus'])){
$id=$_GET['hapus'];
$conn->query("DELETE FROM bookings WHERE id='$id'");
header("Location: booking.php");
}

# CANCEL
if(isset($_GET['batal'])){
$id=$_GET['batal'];
$conn->query("UPDATE bookings SET status='CANCEL' WHERE id='$id'");
header("Location: booking.php");
exit;
}

# DATA AUTOCOMPLETE
$clients=$conn->query("SELECT nama_konseli FROM clients");
$konselor=$conn->query("SELECT username FROM users WHERE role='konselor'");

# DATA BOOKING
$list=$conn->query("
SELECT bookings.*,clients.nama_konseli,konseling.id AS sudah_selesai
FROM bookings
LEFT JOIN clients ON bookings.client_id=clients.id
LEFT JOIN konseling ON konseling.booking_id = bookings.id
ORDER BY booking_date DESC, start_time ASC
");
?>
<!DOCTYPE html>
<html>
<head>

<title>Booking Konseling</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="images/logo1.png">

<!-- ICON -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

body{
font-family:Arial;
background:linear-gradient(#3b65a5,#1e3e73);
margin:0;
padding:0;
}

.header{
background:white;
text-align:center;
padding:25px;
}

.header img{
height:100px;
}

.header h1{
margin:5px;
font-size:22px;
}

.header h2{
margin:5px;
font-size:16px;
font-weight:normal;
}

.header a{
display:inline-block;
margin-top:10px;
color:#2f4f90;
text-decoration:none;
font-weight:bold;
}

.container{
width:700px;
margin:40px auto;
background:white;
padding:30px;
border-radius:10px;
}

h2{
text-align:center;
margin-bottom:20px;
}

label{
font-size:14px;
}

input{
width:100%;
padding:8px;
margin-top:5px;
margin-bottom:10px;
}

.row{
display:flex;
gap:28px;
}

button{
width:100%;
padding:10px;
background:#2f4f90;
color:white;
border:none;
cursor:pointer;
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

.error{
background:#ffd6d6;
padding:10px;
margin-bottom:15px;
color:red;
}

.footer{
text-align:center;
color:white;
padding:20px;
margin-top:40px;
font-size:14px;
}

.badge{
padding:4px 10px;
border-radius:12px;
font-size:12px;
font-weight:bold;
}

.badge-online{
background:#2f6bff;
color:white;
}

.badge-offline{
background:black;
color:white;
}

.selesai{
background:#ffb3b3;
}

.status-booking{
background:#2ecc71;
color:white;
padding:4px 10px;
border-radius:12px;
font-size:12px;
font-weight:bold;
}

.status-selesai{
background:#e74c3c;
color:white;
padding:4px 10px;
border-radius:12px;
font-size:12px;
font-weight:bold;
}

td,th{
border:1px solid #ccc;
padding:8px;
text-align:left;
white-space:nowrap;
}

table{
width:100%;
border-collapse:collapse;
margin-top:20px;
table-layout:auto;
}

td i{
margin-right:10px;
}

</style>

</head>

<body>

<div class="header">

<img src="images/logo.png">

<h1>Sistem Manajemen Konseling</h1>

<h2><b>Form Booking Konseling</b></h2>

<a href="absensi.html">Kembali</a>

</div>

<div class="container">

<?php if($error){ ?>
<div class="error"><?= $error ?></div>
<?php } ?>

<form method="POST">

<input type="hidden" name="id" value="<?= $edit_id ?>">

<label>Cari Klien</label>

<input list="list_client"
name="client_nama"
value="<?=htmlspecialchars($client_input)?>"
placeholder="ketik nama klien"
required>

<datalist id="list_client">

<?php
while($c=$clients->fetch_assoc()){
echo "<option value='$c[nama_konseli]'>";
}
?>

</datalist>


<label>Cari Konselor</label>

<input list="list_konselor"
name="konselor"
value="<?=htmlspecialchars($konselor_input)?>"
placeholder="ketik nama konselor"
required>

<datalist id="list_konselor">

<?php
while($k=$konselor->fetch_assoc()){
echo "<option value='$k[username]'>";
}
?>

</datalist>


<div class="row">

<div style="flex:1">

<label>Tanggal</label>

<input type="date"
name="tanggal"
value="<?=$tanggal_input?>"
required>

</div>

<div style="flex:1; margin-left:10px;">

<label>Metode</label>

<select name="metode" required style="width:100%; padding:8px; margin-top:5px;">

<option value="Online" <?=($metode_input=="Online")?"selected":""?>>Online</option>

<option value="Offline" <?=($metode_input=="Offline")?"selected":""?>>Offline</option>

</select>

</div>

</div>


<div class="row">

<div style="flex:1">

<label>Jam Mulai</label>

<input type="time"
name="jam_mulai"
id="jam_mulai"
value="<?=$mulai_input?>"
required>

</div>

<div style="flex:1">

<label>Jam Selesai</label>

<input type="time"
name="jam_selesai"
id="jam_selesai"
value="<?=$selesai_input?>"
required>

</div>

</div>

<button name="tambah">Simpan Booking</button>

</form>

<h3>Daftar Booking</h3>

<table>

<tr>
<th>Klien</th>
<th>Konselor</th>
<th>Tanggal</th>
<th>Metode</th>
<th>Jam</th>
<th>Status</th>
<th>Aksi</th>
</tr>

<?php
while($r=$list->fetch_assoc()){
?>

<tr 
<?= $r['status']=="CANCEL" ? "style='background:#ffd59e'" : ($r['status']=="SELESAI" || $r['sudah_selesai'] ? "style='background:#ffb3b3'" : "") ?>
>

<td><?= $r['nama_konseli'] ?></td>

<td><?= $r['counselor_username'] ?></td>

<td><?= $r['booking_date'] ?></td>

<td>

<?php
if($r['metode']=="Online"){
echo "<span class='badge badge-online'>ONLINE</span>";
}else{
echo "<span class='badge badge-offline'>OFFLINE</span>";
}
?>

</td>

<td><?= $r['start_time']." - ".$r['end_time'] ?></td>
<td>

<?php
if($r['status']=="CANCEL"){
echo "<span style='background:orange;color:white;padding:4px 10px;border-radius:12px;font-size:12px;font-weight:bold;'>CANCEL</span>";
}elseif($r['status']=="SELESAI" || $r['sudah_selesai']){
echo "<span class='status-selesai'>SELESAI</span>";
}else{
echo "<span class='status-booking'>BOOKING</span>";
}
?>

</td>
<td>

<?php if($r['status']=="CANCEL"){ ?>

<span style="color:#ff8c00;font-weight:bold;">CANCEL</span>

<?php } elseif(!$r['sudah_selesai'] && $r['status']!="SELESAI"){ ?>

<a href="?edit=<?=$r['id']?>" title="Edit">
<i class="fa fa-pen" style="color:orange"></i>
</a>

<a href="?hapus=<?=$r['id']?>" onclick="return confirm('Hapus booking?')" title="Hapus">
<i class="fa fa-trash" style="color:red"></i>
</a>

<a href="?batal=<?=$r['id']?>" onclick="return confirm('Batalkan booking?')" title="Cancel">
<i class="fa fa-ban" style="color:#ff8c00"></i>
</a>

<?php } else { ?>

<span style="color:#e74c3c;font-weight:bold;">SELESAI</span>

<?php } ?>

</td>

</tr>

<?php } ?>

</table>

</div>

<script>

document.getElementById("jam_mulai").addEventListener("change",function(){

let mulai=this.value;

if(mulai){

let parts=mulai.split(":");

let jam=parseInt(parts[0])+1;

if(jam<10) jam="0"+jam;

let selesai=jam+":"+parts[1];

document.getElementById("jam_selesai").value=selesai;

}

});

</script>

<div class="footer">
2026 &copy; Powered by <strong>KONSULTIES</strong>
</div>

</body>
</html>