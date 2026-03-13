<?php




$start_date = $_GET['start_date'] ?? '';
$end_date   = $_GET['end_date'] ?? '';

$where = "WHERE 1=1";

if(!empty($start_date)){
    $where .= " AND booking_date >= '$start_date'";
}

if(!empty($end_date)){
    $where .= " AND booking_date <= '$end_date'";
}

$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

$total_clients = $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();
$total_bookings = $pdo->query("SELECT COUNT(*) FROM bookings $where")->fetchColumn();

$range = $pdo->query("
SELECT 
MIN(booking_date) as tanggal_awal,
MAX(booking_date) as tanggal_akhir
FROM bookings
")->fetch();

$tanggal_awal = $range['tanggal_awal'];
$tanggal_akhir = $range['tanggal_akhir'];



$today = date("Y-m-d");
$today_bookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_date='$today'")->fetchColumn();


$gender_data = $pdo->query("
SELECT lama_baru, COUNT(*) as total
FROM clients
GROUP BY lama_baru
")->fetchAll();

/* DATA AGAMA KONSELI */

$agama_data = $pdo->query("
SELECT agama, COUNT(*) as total
FROM clients
GROUP BY agama
")->fetchAll();

$agama_labels=[];
$agama_values=[];

foreach($agama_data as $a){
$agama_labels[]=$a['agama'];
$agama_values[]=$a['total'];
}


$gender_labels=[];
$gender_values=[];

foreach($gender_data as $g){
$gender_labels[]=$g['lama_baru'];
$gender_values[]=$g['total'];
}


$metode_data = $pdo->query("
SELECT metode, COUNT(*) as total
FROM bookings
$where
GROUP BY metode
")->fetchAll();

$metode_labels=[];
$metode_values=[];

foreach($metode_data as $m){
$metode_labels[]=$m['metode'];
$metode_values[]=$m['total'];
}


$konselor_data = $pdo->query("
SELECT counselor_username, COUNT(*) as total
FROM bookings
$where
GROUP BY counselor_username
")->fetchAll();

$konselor_labels=[];
$konselor_values=[];

foreach($konselor_data as $k){
$konselor_labels[]=$k['counselor_username'];
$konselor_values[]=$k['total'];
}


$tanggal_data = $pdo->query("
SELECT DATE_FORMAT(booking_date,'%Y-%m') as bulan, COUNT(*) as total
FROM bookings
GROUP BY DATE_FORMAT(booking_date,'%Y-%m')
ORDER BY bulan
")->fetchAll();

$tanggal_labels = [];
$tanggal_values = [];
foreach($tanggal_data as $t){
    $tanggal_labels[] = $t['bulan']; // ganti dari booking_date ke bulan
    $tanggal_values[] = $t['total'];
}

$tanggal_growth_values = [];

for($i=0; $i<count($tanggal_values); $i++){
    if($i == 0){
        $tanggal_growth_values[] = 0; // bulan pertama, tidak ada perbandingan
    } else {
        $prev = $tanggal_values[$i-1];
        $curr = $tanggal_values[$i];
        if($prev > 0){
            $growth = (($curr - $prev)/$prev) * 100;
        } else {
            $growth = 0;
        }
        $tanggal_growth_values[] = round($growth,1); // bulatkan 1 desimal
    }
}


/* JAM TERPADAT */

$jam_data = $pdo->query("
SELECT start_time, COUNT(*) as total
FROM bookings
$where
GROUP BY start_time
ORDER BY start_time
")->fetchAll();

$jam_labels=[];
$jam_values=[];

foreach($jam_data as $j){
$jam_labels[]=$j['start_time'];
$jam_values[]=$j['total'];
}


/* HARI TERPADAT */

$hari_data = $pdo->query("
SELECT DAYNAME(booking_date) as hari, COUNT(*) as total
FROM bookings
$where
GROUP BY hari
")->fetchAll();

$hari_labels=[];
$hari_values=[];

foreach($hari_data as $h){
$hari_labels[]=$h['hari'];
$hari_values[]=$h['total'];
}

/* CLIENT BARU PER BULAN */

$client_bulanan = $pdo->query("
SELECT DATE_FORMAT(created_at,'%Y-%m') as bulan, COUNT(*) as total
FROM clients
GROUP BY bulan
ORDER BY bulan
")->fetchAll();

$client_bulan_labels=[];
$client_bulan_values=[];

foreach($client_bulanan as $c){
$client_bulan_labels[]=$c['bulan'];
$client_bulan_values[]=$c['total'];
}

/* PERSENTASE PERUBAHAN CLIENT BULAN KE BULAN */

$client_growth_values=[];

for($i=0;$i<count($client_bulan_values);$i++){

if($i==0){
$client_growth_values[]=0;
}else{

$prev=$client_bulan_values[$i-1];
$curr=$client_bulan_values[$i];

if($prev>0){
$growth=(($curr-$prev)/$prev)*100;
}else{
$growth=0;
}

$client_growth_values[]=round($growth,1);

}

}



/* KONSELING SELESAI PER BULAN */

$konseling_bulanan = $pdo->query("
SELECT DATE_FORMAT(b.booking_date,'%Y-%m') as bulan, COUNT(*) as total
FROM konseling k
LEFT JOIN bookings b ON k.booking_id=b.id
GROUP BY bulan
ORDER BY bulan
")->fetchAll();

$konseling_bulan_labels=[];
$konseling_bulan_values=[];

foreach($konseling_bulanan as $k){
$konseling_bulan_labels[]=$k['bulan'];
$konseling_bulan_values[]=$k['total'];
}


/* PERSENTASE PERUBAHAN KONSELING BULAN KE BULAN */

$konseling_growth_values=[];

for($i=0;$i<count($konseling_bulan_values);$i++){

if($i==0){
$konseling_growth_values[]=0;
}else{

$prev=$konseling_bulan_values[$i-1];
$curr=$konseling_bulan_values[$i];

if($prev>0){
$growth=(($curr-$prev)/$prev)*100;
}else{
$growth=0;
}

$konseling_growth_values[]=round($growth,1);

}

}


/* HITUNG PERSENTASE KENAIKAN / PENURUNAN CLIENT */

$client_growth = 0;

if(count($client_bulan_values) >= 2){

$last = $client_bulan_values[count($client_bulan_values)-1];
$prev = $client_bulan_values[count($client_bulan_values)-2];

if($prev > 0){
$client_growth = (($last - $prev) / $prev) * 100;
}

}


/* HITUNG PERSENTASE KENAIKAN / PENURUNAN KONSELING */

$konseling_growth = 0;

if(count($konseling_bulan_values) >= 2){

$last = $konseling_bulan_values[count($konseling_bulan_values)-1];
$prev = $konseling_bulan_values[count($konseling_bulan_values)-2];

if($prev > 0){
$konseling_growth = (($last - $prev) / $prev) * 100;
}

}

?>




<style>

.dashboard-wrapper{
max-width:1200px;
margin:auto;
padding:20px;
}

.dashboard-cards{
display:grid;
grid-template-columns:repeat(4,1fr);
gap:25px;
margin-bottom:30px;
}

.card{
border-radius:12px;
padding:18px;
box-shadow:0 4px 10px rgba(0,0,0,0.08);
color:#333;
transition:0.2s;
}

.card:hover{
transform:translateY(-3px);
box-shadow:0 6px 14px rgba(0,0,0,0.12);
}

.card h3{
margin:0;
font-size:15px;
color:#666;
}

.card p{
font-size:28px;
margin-top:10px;
font-weight:bold;
color:#2c3e50;
}

table{
width:100%;
border-collapse:collapse;
margin-top:10px;
background:white;
border-radius:10px;
overflow:hidden;
box-shadow:0 3px 12px rgba(0,0,0,0.08);
}

table th{
background:#f7f7f7;
}

table th,table td{
padding:10px;
border-bottom:1px solid #eee;
}

.chart-container{
display:grid;
grid-template-columns:repeat(3,1fr);
gap:25px;
margin-top:30px;
}

.chart-top{
display:grid;
grid-template-columns:repeat(3,1fr);
gap:25px;
margin-bottom:30px;
}

.chart-top .chart-card{
padding:20px;
}


.chart-card{
background:#fff;
border-radius:10px;
padding:30px 20px 40px 20px;
text-align:center;
display:flex;
flex-direction:column;
justify-content:center;
align-items:center;
overflow:visible;
}

.chart-card canvas{
max-height:240px;
margin:20px auto 0 auto;
display:block;
}

.chart-card h3{
margin-bottom:20px;
}

.filter-bar{
background:#f3f6fb;
border:1px solid #e2e8f0;
padding:20px;
border-radius:10px;
box-shadow:0 3px 10px rgba(0,0,0,0.08);
display:grid;
grid-template-columns:1fr 1fr auto;
gap:15px;
align-items:end;
margin-top:60px;
margin-bottom:30px;
}

@media(max-width:1200px){

.dashboard-cards{
grid-template-columns:repeat(2,1fr);
}





}

@media(max-width:700px){

.dashboard-wrapper{
padding:10px;
}

.dashboard-cards{
grid-template-columns:1fr;
gap:15px;
}

/* BARIS GRAFIK ATAS */
.chart-row-gender{
display:grid;
grid-template-columns:1fr !important;
gap:20px;
}

/* BARIS GRAFIK BAWAH */
.chart-row-monthly{
display:grid;
grid-template-columns:1fr !important;
gap:20px;
}

/* setiap card penuh */
.chart-card{
width:100%;
}

.chart-card canvas{
max-height:220px;
}

.filter-bar{
grid-template-columns:1fr;
gap:10px;
}

.filter-bar button{
width:100%;
padding:10px;
}

.filter-bar input{
width:100%;
padding:8px;
}

.chart-card h3{
font-size:15px;
}

}



.card{
padding:20px;
border-radius:12px;
color:#fff;
box-shadow:0 4px 12px rgba(0,0,0,0.08);
transition:0.3s;
}

.card h3{
font-size:13px;
font-weight:500;
margin-bottom:8px;
opacity:0.9;
}


.card h2{
font-size:28px;
font-weight:700;
color:#374151;
letter-spacing:1px;
margin-top:6px;
text-shadow:0 1px 1px rgba(0,0,0,0.05);
}

/* warna masing-masing card */

.card-user{
background: linear-gradient(135deg,#dbeafe,#93c5fd);
}

.card-client{
background: linear-gradient(135deg,#dcfce7,#86efac);
}

.card-booking{
background: linear-gradient(135deg,#ede9fe,#c4b5fd);
}

.card-today{
background: linear-gradient(135deg,#ffedd5,#fdba74);
}

.card{
border-radius:12px;
padding:18px;
box-shadow:0 4px 10px rgba(0,0,0,0.08);
color:#333;
transition:0.2s;
}

.card:hover{
transform:translateY(-3px);
box-shadow:0 6px 14px rgba(0,0,0,0.12);
}

@media(max-width:1200px){
    .chart-top,
    .chart-container {
        grid-template-columns: repeat(2, 1fr); /* tablet 2 kolom */
    }
}

@media(max-width:700px){
    .chart-top,
    .chart-container {
        grid-template-columns: 1fr; /* mobile 1 kolom */
    }
}

.chart-row-monthly {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
    margin-bottom: 30px;
}

.chart-row-gender{
display:grid;
grid-template-columns:repeat(3,1fr);
gap:25px;
align-items:stretch;
}


.dashboard-footer{
margin-top:60px;
padding:20px;
text-align:center;
font-size:13px;
color:#6b7280;
border-top:1px solid #e5e7eb;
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


<h2>Dashboard Admin</h2>

<div class="dashboard-wrapper">




<div class="dashboard-cards">

<div class="card card-user">
<h3>Total User</h3>
<h2><?= $total_users ?></h2>
</div>

<div class="card card-client">
<h3>Total Klien</h3>
<h2><?= $total_clients ?></h2>
</div>

<div class="card card-booking">
<h3>Total Booking</h3>
<h2><?= $total_bookings ?></h2>
</div>

<div class="card card-today">
<h3>Booking Hari Ini</h3>
<h2><?= $today_bookings ?></h2>
</div>

</div>



<div class="chart-row-gender">

<div class="chart-card">
    <canvas id="genderChart"></canvas>
</div>

<div class="chart-card">
<canvas id="agamaChart"></canvas>
</div>

<div class="chart-card">
<canvas id="metodeChart"></canvas>
</div>

</div>

<br>


<div class="chart-row-monthly">
    <div class="chart-card">
        <h3>% Client Baru per Bulan</h3>
        <div style="margin-bottom:10px;font-weight:bold;">
            Perubahan bulan terakhir :
            <span style="color:<?= $client_growth>=0 ? 'green' : 'red' ?>">
                <?= number_format($client_growth,1) ?>%
            </span>
        </div>
        <canvas id="clientBulananChart"></canvas>
    </div>

    <div class="chart-card">
        <h3>Booking per Bulan</h3>
        <canvas id="tanggalChart"></canvas>
    </div>

    <div class="chart-card">
        <h3>% Konseling Selesai per Bulan</h3>
        <div style="margin-bottom:10px;font-weight:bold;">
            Perubahan bulan terakhir :
            <span style="color:<?= $konseling_growth>=0 ? 'green' : 'red' ?>">
                <?= number_format($konseling_growth,1) ?>%
            </span>
        </div>
        <canvas id="konselingBulananChart"></canvas>
    </div>
</div>





<form method="GET" action="<?=$_SERVER['PHP_SELF']?>" class="filter-bar">

<div>
<label>Dari :</label>
<input type="date" name="start_date" value="<?= $_GET['start_date'] ?? '' ?>">
</div>

<div>
<label>Sampai :</label>
<input type="date" name="end_date" value="<?= $_GET['end_date'] ?? '' ?>">
</div>

<div>
<button type="submit">Filter</button>
</div>

</form>


<div class="chart-container"> <!-- baris ketiga, setelah filter -->
    <div class="chart-card"><h3>Aktivitas Konselor</h3><canvas id="konselorChart"></canvas></div>
    <div class="chart-card"><h3>Jam Konseling Tersibuk</h3><canvas id="jamChart"></canvas></div>
    <div class="chart-card"><h3>Hari Konseling Tersibuk</h3><canvas id="hariChart"></canvas></div>
</div>


<div style="margin-bottom:30px;color:#555;font-size:14px;">
Data ditampilkan dari 
<b><?= $start_date ?: $tanggal_awal ?></b> 
sampai 
<b><?= $end_date ?: $tanggal_akhir ?></b>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
</div>
<script>
Chart.register(ChartDataLabels);

const centerTextGender = {
id:'centerTextGender',
afterDraw(chart){

const {ctx} = chart;

const meta = chart.getDatasetMeta(0);
const x = meta.data[0].x;
const y = meta.data[0].y;

ctx.save();

ctx.font = 'bold 18px Arial';
ctx.fillStyle = '#444';
ctx.textAlign = 'center';
ctx.textBaseline = 'middle';

ctx.fillText('GENDER', x, y);

ctx.restore();
}
};

const centerTextAgama = {
id:'centerTextAgama',
afterDraw(chart){

const {ctx} = chart;

const meta = chart.getDatasetMeta(0);
const x = meta.data[0].x;
const y = meta.data[0].y;

ctx.save();

ctx.font = 'bold 18px Arial';
ctx.fillStyle = '#444';
ctx.textAlign = 'center';
ctx.textBaseline = 'middle';

ctx.fillText('AGAMA', x, y);

ctx.restore();
}
};


const centerTextMetode = {
id:'centerTextMetode',
afterDraw(chart){

const {ctx} = chart;

const meta = chart.getDatasetMeta(0);
const x = meta.data[0].x;
const y = meta.data[0].y;

ctx.save();

ctx.font = 'bold 22px Arial';
ctx.fillStyle = '#444';
ctx.textAlign = 'center';
ctx.textBaseline = 'middle';

ctx.fillText('METODE', x, y);

ctx.restore();
}
};



new Chart(document.getElementById('genderChart'),{
type:'doughnut',
data:{
labels: <?= json_encode($gender_labels); ?>,
datasets:[{
data: <?= json_encode($gender_values); ?>,
backgroundColor:[
'#1f4e79',
'#7a1f1f',
'#145a32'
]
}]
},
options:{
layout:{
padding:{
top:10,
bottom:10
}
},
plugins:{
legend:{
position:'bottom'
},
tooltip:{
enabled:true,
intersect:false
},
datalabels:{
color:'#ffffff',
font:{
weight:'bold',
size:14
}
}
}
},
plugins:[centerTextGender]
});

new Chart(document.getElementById('agamaChart'),{
type:'doughnut',
data:{
labels: <?= json_encode($agama_labels); ?>,
datasets:[{
data: <?= json_encode($agama_values); ?>,
backgroundColor:['#3498db','#e74c3c','#2ecc71','#f1c40f','#9b59b6']
}]
},
options:{
cutout:'68%',
maintainAspectRatio:false,
layout:{
padding:{
top:10,
bottom:10
}
},
plugins:{
legend:{
position:'bottom',
labels:{
boxWidth:10,
boxHeight:10,
font:{
size:10
},
padding:8
}
},
datalabels:{
color:'#fff',
font:{
weight:'bold',
size:14
}
}
}
},
plugins:[centerTextAgama]
});

new Chart(document.getElementById('metodeChart'),{
type:'doughnut',
data:{
labels: <?= json_encode($metode_labels); ?>,
datasets:[{
data: <?= json_encode($metode_values); ?>,
backgroundColor:['#1f4e79','#2c3e50']
}]
},
options:{
cutout:'75%',
layout:{
padding:{
top:10,
bottom:10
}
},
plugins:{
legend:{
position:'bottom'
},
datalabels:{
color:'#fff',
font:{
weight:'bold',
size:16
}
}
}
},
plugins:[centerTextMetode]
});


new Chart(document.getElementById('konselorChart'),{
type:'bar',
data:{
labels: <?= json_encode($konselor_labels); ?>,
datasets:[{
label:'Jumlah Klien',
data: <?= json_encode($konselor_values); ?>,
backgroundColor:'#2ecc71'
}]
},
options:{
    layout:{
padding:{
top:30
}
},
plugins:{
legend:{display:false},
datalabels:{
anchor:'end',
align:'top',
color:'#000',
font:{
weight:'bold',
size:12
}
}
}
}
});


new Chart(document.getElementById('tanggalChart'),{
    type:'line',
    data:{
        labels: <?= json_encode($tanggal_labels); ?>,
        datasets:[{
            label:'Booking',
            data: <?= json_encode($tanggal_values); ?>,
            borderColor:'#3498db',
            fill:false,
            tension:0.3
        }]
    },
    options:{
        plugins:{
            datalabels:{
                align:'top',
                anchor:'end',
                color:'#000',
                font:{weight:'bold'},
                formatter:function(value, context){
                    let growth = <?= json_encode($tanggal_growth_values); ?>;
                    if(context.dataIndex==0) return value;
                    let g = growth[context.dataIndex];
                    if(g>0) return value+" (+"+g+"%)";
                    else if(g<0) return value+" ("+g+"%)";
                    else return value;
                }
            }
        },
        responsive:true,
        maintainAspectRatio:false
    }
});


new Chart(document.getElementById('jamChart'),{
type:'bar',
data:{
labels: <?= json_encode($jam_labels); ?>,
datasets:[{
label:'Jumlah Booking',
data: <?= json_encode($jam_values); ?>,
backgroundColor:'#f39c12'
}]
},
options:{
layout:{
padding:{
top:30
}
},
plugins:{
legend:{display:false},
datalabels:{
anchor:'end',
align:'top',
color:'#000',
font:{
weight:'bold',
size:12
}
}
}
}
});


new Chart(document.getElementById('hariChart'),{
type:'bar',
data:{
labels: <?= json_encode($hari_labels); ?>,
datasets:[{
label:'Jumlah Booking',
data: <?= json_encode($hari_values); ?>,
backgroundColor:'#9b59b6'
}]
},
options:{
layout:{
padding:{
top:30
}
},
plugins:{
legend:{display:false},
datalabels:{
anchor:'end',
align:'top',
color:'#000',
font:{
weight:'bold',
size:12
}
}
}
}
});

new Chart(document.getElementById('clientBulananChart'),{
type:'line',
data:{
labels: <?= json_encode($client_bulan_labels); ?>,
datasets:[{
label:'Client Baru',
data: <?= json_encode($client_bulan_values); ?>,
borderColor:'#27ae60',
fill:false,
tension:0.3
}]
},
options:{
layout:{
padding:{
top:30
}
},    
plugins:{
datalabels:{
align:'top',
anchor:'end',
color:'#000',
formatter:function(value,context){

let growth = <?= json_encode($client_growth_values) ?>;

if(context.dataIndex==0){
return value;
}

let g = growth[context.dataIndex];

if(g>0){
return value + " (+"+g+"%)";
}else if(g<0){
return value + " ("+g+"%)";
}else{
return value;
}

},
font:{weight:'bold'}
}
}
}
});


new Chart(document.getElementById('konselingBulananChart'),{
type:'bar',
data:{
labels: <?= json_encode($konseling_bulan_labels); ?>,
datasets:[{
label:'Konseling Selesai',
data: <?= json_encode($konseling_bulan_values); ?>,
backgroundColor:'#e67e22'
}]
},
options:{
layout:{
padding:{
top:30
}
},    
plugins:{
legend:{display:false},
datalabels:{
anchor:'end',
align:'top',
color:'#000',
formatter:function(value,context){

let growth = <?= json_encode($konseling_growth_values) ?>;

if(context.dataIndex==0){
return value;
}

let g = growth[context.dataIndex];

if(g>0){
return value + " (+"+g+"%)";
}else if(g<0){
return value + " ("+g+"%)";
}else{
return value;
}

},
font:{weight:'bold'}
}
}
}
});


</script>

<div class="dashboard-footer">
2026 © Powered by <b>KONSULTIES</b>
</div>