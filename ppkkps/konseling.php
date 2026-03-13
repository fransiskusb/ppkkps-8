<?php
session_start();

$conn = new mysqli("localhost","ppkn7254__adm1n_smk","050402Fb","ppkn7254_smkppkkps");

$konselor = $_SESSION['username'];

if ($conn->connect_error) {
    die("Koneksi gagal");
}

# SIMPAN KONSELING
if(isset($_POST['simpan'])){

$booking_id=$_POST['booking_id'];
$kode=$_POST['kode_masalah'];
$masalah=$_POST['permasalahan'];
$solusi=$_POST['solusi'];

$conn->query("INSERT INTO konseling
(booking_id,kode_masalah,permasalahan,solusi)
VALUES
('$booking_id','$kode','$masalah','$solusi')");

header("Location: konseling.php");
exit;
}

# UPDATE
if(isset($_POST['update'])){

$id=$_POST['id'];

$conn->query("UPDATE konseling SET
kode_masalah='$_POST[kode_masalah]',
permasalahan='$_POST[permasalahan]',
solusi='$_POST[solusi]'
WHERE id='$id'");

header("Location: konseling.php");
exit;
}

# HAPUS
if(isset($_GET['hapus'])){

$id=$_GET['hapus'];

$conn->query("DELETE FROM konseling WHERE id='$id'");

header("Location: konseling.php");
}

# DATA BOOKING
$list=$conn->query("
SELECT bookings.*,bookings.client_id,clients.nama_konseli,
konseling.id as kid,
konseling.kode_masalah,
konseling.permasalahan,
konseling.solusi
FROM bookings
LEFT JOIN clients ON bookings.client_id=clients.id
LEFT JOIN konseling ON bookings.id=konseling.booking_id
WHERE booking_date >= CURDATE()
AND bookings.counselor_username='$konselor'
ORDER BY booking_date,start_time
");

?>

<!DOCTYPE html>
<html>
<head>

<title>Konseling</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="images/logo1.png">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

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

.done{
background:#ffd4d4;
}

button{
padding:8px 12px;
background:#2f4f90;
color:white;
border:none;
cursor:pointer;
}

.footer{
text-align:center;
color:white;
padding:20px;
margin-top:40px;
}





}

/* POPUP MODAL RESPONSIVE SEMUA DEVICE */

#popup{
display:none;
position:fixed;
top:0;
left:0;
width:100%;
height:100%;
background:rgba(0,0,0,0.5);
}

/* BOX POPUP */
#popup .modal-box{
background:white;
width:92%;
max-width:520px;
margin:30px auto;
padding:20px;
border-radius:10px;
box-sizing:border-box;
overflow:auto;
}

@media (max-width:600px){

#popup .modal-box{
width:92%;
max-width:420px;
margin:20px auto;
padding:18px;
}

#popup input,
#popup select,
#popup textarea{
font-size:16px;
}

}

/* FORM 1 KOLOM */
#popup label{
display:block;
margin-top:12px;
font-weight:bold;
}

#popup input,
#popup select,
#popup textarea{
width:100%;
padding:10px;
margin-top:5px;
box-sizing:border-box;
font-size:15px;
}

#popup textarea{
min-height:120px;
}

/* TOMBOL */
#popup .btn-group{
margin-top:15px;
}

#popup .btn-group button{
padding:10px 18px;
margin-right:10px;
}

</style>

<script>

function bukaForm(id,nama,konselor,tanggal,jam,kode,masalah,solusi,kid){

document.getElementById("booking_id").value=id;
document.getElementById("nama").value=nama;
document.getElementById("konselor").value=konselor;
document.getElementById("tanggal").value=tanggal;
document.getElementById("jam").value=jam;

document.getElementById("kode_masalah").value=kode || "";
document.getElementById("permasalahan").value=masalah || "";
document.getElementById("solusi").value=solusi || "";

if(kid){
document.getElementById("mode").value="update";
document.getElementById("kid").value=kid;
document.getElementById("btnSubmit").name="update";
}else{
document.getElementById("mode").value="simpan";
document.getElementById("btnSubmit").name="simpan";
}

document.getElementById("popup").style.display="block";

}

function tutup(){
document.getElementById("popup").style.display="none";
}

</script>

</head>

<body>

<div class="header">

<img src="images/logo.png">

<h2>Sistem Manajemen Konseling</h2>

<h3>Modul Konseling</h3>

<a href="absensi.html">Kembali</a>

</div>


<div class="container">

<h3>Daftar Booking Konseling</h3>

<table>

<tr>
<th>Klien</th>
<th>Konselor</th>
<th>Tanggal</th>
<th>Jam</th>
<th>Status</th>
<th>Aksi</th>
<th>Riwayat</th>
</tr>

<?php
while($r=$list->fetch_assoc()){

$class="";
$status="";

if($r['kid']){
$class="done";
$status="SELESAI";
}

?>

<tr class="<?=$class?>">

<td><?=$r['nama_konseli']?></td>

<td><?=$r['counselor_username']?></td>

<td><?=$r['booking_date']?></td>

<td><?=$r['start_time']?> - <?=$r['end_time']?></td>

<td><?=$status?></td>

<td>

<?php if(!$r['kid']){ ?>

<a href="javascript:void(0)"
onclick="bukaForm(
'<?=$r['id']?>',
'<?=$r['nama_konseli']?>',
'<?=$r['counselor_username']?>',
'<?=$r['booking_date']?>',
'<?=$r['start_time']?> - <?=$r['end_time']?>',
'','','',''
)">
<i class="fa fa-plus"></i>
</a>

<?php }else{ ?>

<a href="javascript:void(0)"
onclick="bukaForm(
'<?=$r['id']?>',
'<?=$r['nama_konseli']?>',
'<?=$r['counselor_username']?>',
'<?=$r['booking_date']?>',
'<?=$r['start_time']?> - <?=$r['end_time']?>',
'<?=$r['kode_masalah']?>',
'<?=htmlspecialchars($r['permasalahan'],ENT_QUOTES)?>',
'<?=htmlspecialchars($r['solusi'],ENT_QUOTES)?>',
'<?=$r['kid']?>'
)">
<i class="fa fa-pen"></i>
</a>

<a href="?hapus=<?=$r['kid']?>"
onclick="return confirm('Hapus konseling?')">
<i class="fa fa-trash"></i>
</a>

<?php } ?>

</td>



<td>

<a href="riwayat.php?client=<?=$r['client_id']?>">
<i class="fa-solid fa-clock"></i>
</a>

</td>




</tr>

<?php } ?>

</table>

</div>


<!-- POPUP FORM -->

<div id="popup" style="display:none;
position:fixed;
top:0;
left:0;
width:100%;
height:100%;
background:rgba(0,0,0,0.5);">

<div class="modal-box">


<h3>Input Konseling</h3>

<form method="POST">
    
    
    <input type="hidden" name="id" id="kid">
<input type="hidden" id="mode">
    

<input type="hidden" name="booking_id" id="booking_id">

<label>Klien</label>
<input id="nama" disabled>

<label>Konselor</label>
<input id="konselor" disabled>

<label>Tanggal</label>
<input id="tanggal" disabled>

<label>Jam</label>
<input id="jam" disabled>

<br><br>

<label>Kode Masalah</label>

<select name="kode_masalah" id="kode_masalah" required>

<option value="">-- pilih --</option>
<option value="A">A. Ekonomi (hutang piutang, pekerjaan)</option>
<option value="B">B. Keluarga (perselisihan, perceraian, abortus)</option>
<option value="C">C. Sakit Penyakit (fisik, jiwa, insomnia)</option>
<option value="D">D. Hub. Sosial (perpecahan, pertikaian)</option>
<option value="E">E. Ketergantungan (alkohol, rokok, ganja, narkoba, sex, judi, dsb.)</option>
<option value="F">F. Pandangan hidup (luka batin, keagamaan)</option>
<option value="G">G. Kuasa kegelapan</option>
<option value="H">H. Sekolah/kuliah</option>
<option value="I">I. Iman</option>
<option value="J">J. Pernikahan</option>
<option value="K">K. Kepribadian</option>
<option value="L">L. Lain-lain</option>

</select>

<br><br>

<label>Permasalahan</label>

<textarea name="permasalahan" id="permasalahan" style="width:100%" required></textarea>

<br><br>

<label>Solusi</label>

<textarea name="solusi" id="solusi" style="width:100%" required></textarea>

<br><br>

<div class="btn-group">
<button id="btnSubmit" name="simpan">Simpan</button>
<button type="button" onclick="tutup()">Batal</button>
</div>

</form>

</div>

</div>


<div class="footer">
2026 &copy; Powered by <strong>KONSULTIES</strong>
</div>

</body>
</html>