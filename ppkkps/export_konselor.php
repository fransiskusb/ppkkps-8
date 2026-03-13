<?php

session_start();

$db_host = 'localhost';
$db_name = 'ppkn7254_smkppkkps';
$db_user = 'ppkn7254__adm1n_smk';
$db_pass = '050402Fb';

$pdo = new PDO(
"mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
$db_user,
$db_pass,
[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]
);

$month = $_GET['month'] ?? date('m');
$year  = $_GET['year'] ?? date('Y');

$start_date = "$year-$month-01";
$end_date   = date("Y-m-t",strtotime($start_date));
$total_days = date('t',strtotime($start_date));

$query = "
SELECT
counselor_username AS counselor_name,
COUNT(CASE WHEN metode='Offline' THEN 1 END) AS offline_count,
COUNT(CASE WHEN metode='Online' THEN 1 END) AS online_count
FROM bookings
WHERE booking_date BETWEEN :start AND :end
GROUP BY counselor_username
";

$stmt=$pdo->prepare($query);
$stmt->execute([
'start'=>$start_date,
'end'=>$end_date
]);

$counselors=$stmt->fetchAll(PDO::FETCH_ASSOC);

$weeks=[];

$weeks[]=["Week 1","$year-$month-01","$year-$month-01"];

if($total_days>=2)  $weeks[]=["Week 2","$year-$month-02","$year-$month-08"];
if($total_days>=9)  $weeks[]=["Week 3","$year-$month-09","$year-$month-15"];
if($total_days>=16) $weeks[]=["Week 4","$year-$month-16","$year-$month-22"];
if($total_days>=23) $weeks[]=["Week 5","$year-$month-23","$year-$month-".min(29,$total_days)];
if($total_days>=30) $weeks[]=["Week 6","$year-$month-30","$year-$month-$total_days"];


header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=laporan_konselor.xls");

$bulan_nama = [
"01"=>"Januari","02"=>"Februari","03"=>"Maret","04"=>"April",
"05"=>"Mei","06"=>"Juni","07"=>"Juli","08"=>"Agustus",
"09"=>"September","10"=>"Oktober","11"=>"November","12"=>"Desember"
];

echo "LAPORAN KONSELI PER KONSELOR\n";
echo "Periode : ".$bulan_nama[$month]." ".$year."\n\n";


echo "No\tNama Konselor\t";

foreach($weeks as $w){

$start=date('j',strtotime($w[1]));
$end=date('j',strtotime($w[2]));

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