<?php
session_start();

$conn = new mysqli("localhost","ppkn7254__adm1n_smk","050402Fb","ppkn7254_smkppkkps");

if ($conn->connect_error) {
    die("Koneksi gagal");
}

$konselor = $_SESSION['username'];

# =========================
# STATISTIK MASALAH
# =========================

$masalah = $conn->query("
SELECT konseling.kode_masalah, COUNT(*) as jumlah
FROM bookings
LEFT JOIN konseling ON konseling.booking_id = bookings.id
WHERE bookings.counselor_username='$konselor'
AND konseling.kode_masalah IS NOT NULL
GROUP BY konseling.kode_masalah
");

$A=0;
$B=0;
$C=0;

while($m=$masalah->fetch_assoc()){

if($m['kode_masalah']=="A") $A=$m['jumlah'];
if($m['kode_masalah']=="B") $B=$m['jumlah'];
if($m['kode_masalah']=="C") $C=$m['jumlah'];

}

# =========================
# KONSELING PER BULAN
# =========================

$bulan = $conn->query("
SELECT 
MONTH(konseling.created_at) as bulan,
COUNT(*) as total
FROM konseling
JOIN bookings ON bookings.id = konseling.booking_id
WHERE bookings.counselor_username='$konselor'
GROUP BY MONTH(konseling.created_at)
ORDER BY MONTH(konseling.created_at)
");

$data_bulan = array_fill(1,12,0);

while($b = $bulan->fetch_assoc()){
    $data_bulan[$b['bulan']] = $b['total'];
}

?>

<!DOCTYPE html>
<html>

<head>

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Laporan Konseling</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="images/logo1.png">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>

<style>

body{
    overflow-x:hidden;
font-family:Arial;
background:linear-gradient(#3b65a5,#1e3e73);
margin:0;
}

*{
box-sizing:border-box;
}

html,body{
overflow-x:hidden;
}


.header{
background:white;
text-align:center;
padding:25px 15px;
box-sizing:border-box;
}

.header img{
height:100px;
}

.container-header{
max-width:1000px;
width:95%;
margin:auto;
box-sizing:border-box;
}

.container{
max-width:1000px;
width:95%;
margin:25px auto;
background:white;
padding:25px;
border-radius:10px;
box-sizing:border-box;
}

.grid{
display:grid;
grid-template-columns:1fr 1fr;
gap:40px;
margin-top:30px;
}

.card{
background:#f5f5f5;
padding:20px;
border-radius:10px;
box-shadow:0 3px 8px rgba(0,0,0,0.2);
display:flex;
flex-direction:column;
align-items:center;
}

.footer{
text-align:center;
color:white;
padding:20px;
margin-top:40px;
}

a{
text-decoration:none;
background:#2f4f90;
color:white;
padding:10px 15px;
}

/* TAMPILAN KHUSUS HANDPHONE */

@media (max-width:768px){

.container{
width:100%;
margin:15px auto;
padding:15px;
}

.grid{
grid-template-columns:1fr;
gap:20px;
}

.card{
width:100%;
}

}

canvas{
width:100% !important;
height:auto !important;
}

</style>

</head>

<body>

<div class="header">
<div class="container-header">

<img src="images/logo.png">

<h2>Sistem Manajemen Konseling</h2>

<h3>Laporan Konseling</h3>

<a href="absensi.html">Kembali</a>

</div>
</div>

<div class="container">

<h2>Dashboard Konseling Konselor : <?=$konselor?></h2>

<div class="grid">

<div class="card">

<h3>Statistik Masalah Konseling</h3>

<div style="height:260px">
<canvas id="chartMasalah"></canvas>
</div>

</div>


<div class="card">

<h3>Jumlah Konseling Per Bulan</h3>

<div style="height:260px">
    <canvas id="chartBulan"></canvas>
</div>

</div>

</div>

</div>

<div class="footer">
2026 &copy; Powered by <strong>KONSULTIES</strong>
</div>


<script>

// ======================
// CHART MASALAH
// ======================

new Chart(document.getElementById("chartMasalah"),{

type:'pie',

data:{
labels:[
'Perkawinan',
'Keluarga',
'Uang'
],

datasets:[{
data:[
<?=$A?>,
<?=$B?>,
<?=$C?>
],
backgroundColor:[
'#ff6384',
'#36a2eb',
'#ffce56'
]
}]
},

plugins:[ChartDataLabels],

options:{
responsive:true,
maintainAspectRatio:false,

plugins:{
legend:{
position:'bottom'
},
datalabels:{
color:'#fff',
font:{
weight:'bold',
size:14
},
formatter:function(value){
return value==0 ? '' : value;
}
}
}

}

});


// ======================
// CHART BULAN
// ======================

var ctxBulan = document.getElementById("chartBulan").getContext("2d");

new Chart(ctxBulan,{

type:'bar',

data:{
labels:[
'Jan','Feb','Mar','Apr','Mei','Jun',
'Jul','Agu','Sep','Okt','Nov','Des'
],

datasets:[{
label:'Jumlah Konseling',
data:[
<?=$data_bulan[1]?>,
<?=$data_bulan[2]?>,
<?=$data_bulan[3]?>,
<?=$data_bulan[4]?>,
<?=$data_bulan[5]?>,
<?=$data_bulan[6]?>,
<?=$data_bulan[7]?>,
<?=$data_bulan[8]?>,
<?=$data_bulan[9]?>,
<?=$data_bulan[10]?>,
<?=$data_bulan[11]?>,
<?=$data_bulan[12]?>
],
backgroundColor:'#2f4f90'
}]
},

plugins:[ChartDataLabels],

options:{
responsive:true,

plugins:{
legend:{
display:false
},
datalabels:{
anchor:'end',
align:'top',
offset:4,
color:'#000',
font:{
weight:'bold',
size:12
},
formatter:function(value){
return value==0 ? '' : value;
}
}
},

scales:{
y:{
beginAtZero:true,
ticks:{
stepSize:1
}
}
}

}

});

</script>




</body>
</html>