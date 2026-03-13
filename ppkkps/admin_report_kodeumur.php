<?php
session_start();
ini_set('display_errors',1);
error_reporting(E_ALL);

$pdo = new PDO(
"mysql:host=localhost;dbname=ppkn7254_smkppkkps;charset=utf8mb4",
"ppkn7254__adm1n_smk",
"050402Fb",
[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]
);

$month = $_GET['month'] ?? date('m');
$year  = $_GET['year'] ?? date('Y');

$start = "$year-$month-01";
$end   = date("Y-m-t",strtotime($start));

$bulan=[
"01"=>"Januari","02"=>"Februari","03"=>"Maret","04"=>"April",
"05"=>"Mei","06"=>"Juni","07"=>"Juli","08"=>"Agustus",
"09"=>"September","10"=>"Oktober","11"=>"November","12"=>"Desember"
];

# =====================================================
# LAPORAN KODE MASALAH
# =====================================================

$kodeList = range('A','L');
$dataKode=[];
$totalLama = 0;
$totalBaru = 0;
foreach($kodeList as $kode){

$stmt=$pdo->prepare("
SELECT
SUM(CASE WHEN clients.created_at < :start THEN 1 ELSE 0 END) AS lama,
SUM(CASE WHEN clients.created_at BETWEEN :start AND :end THEN 1 ELSE 0 END) AS baru
FROM konseling
JOIN bookings ON konseling.booking_id = bookings.id
JOIN clients ON bookings.client_id = clients.id
WHERE konseling.kode_masalah = :kode
AND bookings.booking_date BETWEEN :start AND :end
");

$stmt->execute([
'kode'=>$kode,
'start'=>$start,
'end'=>$end
]);

$dataKode[$kode]=$stmt->fetch(PDO::FETCH_ASSOC);

$totalLama += $dataKode[$kode]['lama'];
$totalBaru += $dataKode[$kode]['baru'];
}

# =====================================================
# KELOMPOK UMUR
# =====================================================
$totalL = 0;
$totalP = 0;
$umurData=[
"<11"=>['L'=>0,'P'=>0],
"11-20"=>['L'=>0,'P'=>0],
"21-30"=>['L'=>0,'P'=>0],
"31-40"=>['L'=>0,'P'=>0],
"41-50"=>['L'=>0,'P'=>0],
"51-60"=>['L'=>0,'P'=>0],
">60"=>['L'=>0,'P'=>0],
];

$stmt=$pdo->prepare("
SELECT tgl_lahir, lama_baru
FROM bookings
JOIN clients ON bookings.client_id = clients.id
WHERE bookings.booking_date BETWEEN :start AND :end
");

$stmt->execute([
'start'=>$start,
'end'=>$end
]);

while($r=$stmt->fetch(PDO::FETCH_ASSOC)){

$umur=date('Y')-date('Y',strtotime($r['tgl_lahir']));

if($umur < 11) $key="<11";
elseif($umur<=20) $key="11-20";
elseif($umur<=30) $key="21-30";
elseif($umur<=40) $key="31-40";
elseif($umur<=50) $key="41-50";
elseif($umur<=60) $key="51-60";
else $key=">60";

if($r['lama_baru']=="Pria"){
$umurData[$key]['L']++;
$totalL++;
}

if($r['lama_baru']=="Wanita"){
$umurData[$key]['P']++;
$totalP++;
}

}

# =====================================================
# EXPORT EXCEL
# =====================================================

if(isset($_GET['export'])){

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=laporan_kode_umur.xls");

echo "JUMLAH KONSELI PER KONSELOR\n";
echo "Bulan : ".$bulan[$month]." ".$year."\n\n";

echo "KODE\tLAMA\tKODE\tBARU\tTOTAL\n";

foreach($kodeList as $k){

$lama=$dataKode[$k]['lama'] ?? 0;
$baru=$dataKode[$k]['baru'] ?? 0;

echo "$k\t$lama\t$k\t$baru\t".($lama+$baru)."\n";
}

echo "TOTAL\t$totalLama\t\t$totalBaru\t".($totalLama+$totalBaru)."\n";

echo "\n\nKELOMPOK UMUR\n";
echo "UMUR\tL\tP\n";

foreach($umurData as $u=>$v){

echo "$u\t".$v['L']."\t".$v['P']."\n";

}
echo "TOTAL\t$totalL\t$totalP\n";
exit;

}

?>

<!DOCTYPE html>
<html>
<head>
<title>Laporan Kode & Umur</title>

<style>

body{font-family:Arial;margin:30px}

table{
border-collapse:collapse;
margin-top:20px
}

th,td{
border:1px solid #000;
padding:8px;
text-align:center
}

th{
background:#eee
}

select,button{
padding:8px;
margin:5px
}

.dashboard-footer{
margin-top:60px;
padding:20px;
text-align:center;
font-size:13px;
color:#6b7280;
border-top:1px solid #e5e7eb;
box-shadow:0 -2px 8px rgba(0,0,0,0.03);
}

</style>

</head>

<body>

<h2>JUMLAH KONSELI PER KONSELOR</h2>
<h3>Bulan : <?=$bulan[$month]." ".$year?></h3>

<form method="get" action="admin.php">

<input type="hidden" name="page" value="report_kodeumur">

<select name="month">

<?php
foreach($bulan as $num=>$name){
echo "<option value='$num'".($month==$num?" selected":"").">$name</option>";
}
?>

</select>

<select name="year">
<option value="2026" <?=$year==2026?'selected':''?>>2026</option>
<option value="2025" <?=$year==2025?'selected':''?>>2025</option>
</select>

<button type="submit">Filter</button>

</form>

<button onclick="window.open('admin_report_kodeumur.php?month=<?=$month?>&year=<?=$year?>&export=1')">
Export Excel
</button>

<table>

<tr>
<th>KODE</th>
<th>LAMA</th>
<th>KODE</th>
<th>BARU</th>
<th>TOTAL</th>
</tr>

<?php foreach($kodeList as $k):

$lama=$dataKode[$k]['lama'] ?? 0;
$baru=$dataKode[$k]['baru'] ?? 0;

?>

<tr>
<td><?=$k?></td>
<td><?=$lama?></td>
<td><?=$k?></td>
<td><?=$baru?></td>
<td><?=$lama+$baru?></td>
</tr>

<?php endforeach; ?>

<tr>
<th>TOTAL</th>
<th><?=$totalLama?></th>
<th></th>
<th><?=$totalBaru?></th>
<th><?=$totalLama+$totalBaru?></th>
</tr>

</table>

<h2><br>KELOMPOK UMUR</h2>

<table>

<tr>
<th>UMUR</th>
<th>L</th>
<th>P</th>
</tr>

<?php foreach($umurData as $u=>$v): ?>

<tr>
<td><?=$u?></td>
<td><?=$v['L']?></td>
<td><?=$v['P']?></td>
</tr>

<?php endforeach; ?>

<tr>
<th>TOTAL</th>
<th><?=$totalL?></th>
<th><?=$totalP?></th>
</tr>

</table>
<div class="dashboard-footer">
2026 © Powered by <b>KONSULTIES</b>
</div>
</body>
</html>