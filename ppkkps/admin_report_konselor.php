<?php
ob_start();
session_start();

ini_set('display_errors', 1);
error_reporting(E_ALL);
$db_host = 'localhost';
$db_name = 'ppkn7254_smkppkkps';
$db_user = 'ppkn7254__adm1n_smk';
$db_pass = '050402Fb';


try {
    $dsn = "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4";
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');

$start_date = "$year-$month-01";
$end_date = date("Y-m-t", strtotime($start_date));

$total_days = date('t', strtotime($start_date));

$query = "
SELECT
    counselor_username AS counselor_name,
    COUNT(CASE WHEN metode='Offline' THEN 1 END) AS offline_count,
    COUNT(CASE WHEN metode='Online' THEN 1 END) AS online_count
FROM bookings
WHERE booking_date BETWEEN :start AND :end
GROUP BY counselor_username
";

$stmt = $pdo->prepare($query);
$stmt->execute([
'start'=>$start_date,
'end'=>$end_date
]);

$counselors = $stmt->fetchAll(PDO::FETCH_ASSOC);

$weeks = [];

$weeks[] = ["Week 1", "$year-$month-01", "$year-$month-01"];

if ($total_days >= 2) $weeks[] = ["Week 2", "$year-$month-02", "$year-$month-08"];
if ($total_days >= 9) $weeks[] = ["Week 3", "$year-$month-09", "$year-$month-15"];
if ($total_days >= 16) $weeks[] = ["Week 4", "$year-$month-16", "$year-$month-22"];
if ($total_days >= 23) $weeks[] = ["Week 5", "$year-$month-23", "$year-$month-".min(29,$total_days)];

if ($total_days >= 30) $weeks[] = ["Week 6", "$year-$month-30", "$year-$month-$total_days"];


if(isset($_GET['export']) && $_GET['export']==1){

ob_clean();

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="konselor_report.xls"');
header('Cache-Control: max-age=0');

echo "No\tNama Konselor\t";

foreach($weeks as $w){

$start = date('j',strtotime($w[1]));
$end = date('j',strtotime($w[2]));

echo $w[0]." ($start".($start!=$end?"-$end":"").")\t";

}

echo "Total Offline\tTotal Online\tTotal\n";

foreach($counselors as $i=>$c){

echo ($i+1)."\t".$c['counselor_name']."\t";

foreach($weeks as $w){

$stmt2=$pdo->prepare("
SELECT COUNT(*)
FROM bookings
WHERE counselor_username=:c
AND booking_date BETWEEN :s AND :e
");

$stmt2->execute([
'c'=>$c['counselor_name'],
's'=>$w[1],
'e'=>$w[2]
]);

echo $stmt2->fetchColumn()."\t";

}

echo $c['offline_count']."\t".$c['online_count']."\t".($c['offline_count']+$c['online_count'])."\n";

}

exit;

}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Laporan Konselor</title>

<style>

body{
font-family:Arial;
margin:20px;
}

table{
width:100%;
border-collapse:collapse;
margin-top:20px;
}

th,td{
border:1px solid #ddd;
padding:8px;
text-align:center;
}

th{
background:#f4f4f4;
}

select,button{
padding:8px;
margin:5px;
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

<h2>Laporan Konselor</h2>

<form method="get" action="admin.php">

<input type="hidden" name="page" value="report_konselor">

<label for="month">Pilih Bulan:</label>
<select name="month">

<?php
$months=[
"01"=>"Januari","02"=>"Februari","03"=>"Maret","04"=>"April",
"05"=>"Mei","06"=>"Juni","07"=>"Juli","08"=>"Agustus",
"09"=>"September","10"=>"Oktober","11"=>"November","12"=>"Desember"
];

foreach($months as $num=>$name){

echo "<option value='$num'".($month==$num?" selected":"").">$name</option>";

}
?>

</select>

<select name="year">

<option value="2026" <?= $year==2026?'selected':'' ?>>2026</option>
<option value="2025" <?= $year==2025?'selected':'' ?>>2025</option>

</select>

<button type="submit">Filter</button>

</form>

<button onclick="downloadExcel()">
Export Excel
</button>

<script>
function downloadExcel(){

window.open('export_konselor.php?month=<?=$month?>&year=<?=$year?>');

setTimeout(function(){
alert("Download sukses");
},800);

}
</script>


<table>

<thead>

<tr>

<th>No</th>
<th>Nama Konselor</th>

<?php foreach($weeks as $w): ?>

<?php
$start=date('j',strtotime($w[1]));
$end=date('j',strtotime($w[2]));
?>

<th><?=$w[0]?><br>(<?=$start?><?=$start!=$end?"-$end":""?>)</th>

<?php endforeach; ?>

<th>Total Offline</th>
<th>Total Online</th>
<th>Total</th>

</tr>

</thead>

<tbody>

<?php foreach($counselors as $i=>$c): ?>

<tr>

<td><?=$i+1?></td>
<td><?=$c['counselor_name']?></td>

<?php foreach($weeks as $w): ?>

<?php

$stmt2=$pdo->prepare("
SELECT COUNT(*)
FROM bookings
WHERE counselor_username=:c
AND booking_date BETWEEN :s AND :e
");

$stmt2->execute([
'c'=>$c['counselor_name'],
's'=>$w[1],
'e'=>$w[2]
]);

$totalWeek=$stmt2->fetchColumn();

?>

<td><?=$totalWeek?></td>

<?php endforeach; ?>

<td><?=$c['offline_count']?></td>
<td><?=$c['online_count']?></td>
<td><?=$c['offline_count']+$c['online_count']?></td>

</tr>

<?php endforeach; ?>

</tbody>

</table>
<div class="dashboard-footer">
2026 © Powered by <b>KONSULTIES</b>
</div>
</body>
</html>