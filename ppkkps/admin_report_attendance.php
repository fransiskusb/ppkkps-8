<?php
// admin_report_attendance.php - HANYA bagian content


if($start_date != ''){
$query .= " AND DATE(a.photo_datetime) >= '$start_date'";
}

if($end_date != ''){
$query .= " AND DATE(a.photo_datetime) <= '$end_date'";
}

$query .= "
GROUP BY u.username, DATE(a.photo_datetime)
ORDER BY DATE(a.photo_datetime) DESC
";
// Build query with filters
$query = "
SELECT 
    u.username,
    DATE(a.photo_datetime) AS tanggal_absen,
    TIME(a.photo_datetime) AS jam_absen,
    a.mode AS mode_absensi,
    COUNT(a.id) AS jumlah_kehadiran
FROM attendance_photos a
LEFT JOIN users u ON a.employee_id = u.username
WHERE 1=1
";

$params = [];

if (!empty($start_date)) {
    $query .= " AND DATE(a.photo_datetime) >= ?";
    $params[] = $start_date;
}

if (!empty($end_date)) {
    $query .= " AND DATE(a.photo_datetime) <= ?";
    $params[] = $end_date;
}

$query .= " GROUP BY u.username, DATE(a.photo_datetime), a.mode ORDER BY DATE(a.photo_datetime) DESC";

// Get attendance data
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$attendance = $stmt->fetchAll();


// =============================
// REKAP KEHADIRAN PER USER
// =============================

$query_summary = "
SELECT 
    u.username,

    COUNT(DISTINCT CASE WHEN a.mode='OFFLINE' THEN DATE(a.photo_datetime) END) 
    AS hari_offline,

    COUNT(DISTINCT CASE WHEN a.mode='ONLINE' THEN DATE(a.photo_datetime) END) 
    AS hari_online,

    COUNT(DISTINCT DATE(a.photo_datetime)) 
    AS total_hari_masuk

FROM attendance_photos a
LEFT JOIN users u ON a.employee_id = u.username
WHERE 1=1
";

$params_summary = [];

if (!empty($start_date)) {
    $query_summary .= " AND DATE(a.photo_datetime) >= ?";
    $params_summary[] = $start_date;
}

if (!empty($end_date)) {
    $query_summary .= " AND DATE(a.photo_datetime) <= ?";
    $params_summary[] = $end_date;
}

$query_summary .= " GROUP BY u.username ORDER BY total_hari_masuk DESC";

$stmt_summary = $pdo->prepare($query_summary);
$stmt_summary->execute($params_summary);
$summary = $stmt_summary->fetchAll();



// Check if geolocation columns exist
$stmt_check = $pdo->query("SHOW COLUMNS FROM attendance_photos LIKE 'latitude'");
$has_geolocation = $stmt_check->rowCount() > 0;
?>

<!-- HANYA KONTEN LAPORAN - TANPA HEADER/NAVIGATION -->
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
        <h2>Laporan Absensi <?php echo $has_geolocation ? '&#x1F4C2;' : ''; ?></h2>
        <div style="display: flex; gap: 10px; align-items: center;">
            <!-- Filter Form -->
            <form method="GET" class="filter-form" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <input type="hidden" name="page" value="report_attendance">
                <div class="filter-group">
                    <label style="font-size: 0.8rem; display: block; margin-bottom: 2px;">Dari Tanggal:</label>
                    <input type="date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>" style="padding: 5px; border: 1px solid #ddd; border-radius: 3px;">
                </div>
                <div class="filter-group">
                    <label style="font-size: 0.8rem; display: block; margin-bottom: 2px;">Sampai Tanggal:</label>
                    <input type="date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>" style="padding: 5px; border: 1px solid #ddd; border-radius: 3px;">
                </div>
                <button type="submit" style="padding: 5px 15px; margin-top: 18px; background: #0366d6; color: white; border: none; border-radius: 3px; cursor: pointer;">Filter</button>
                <?php if (!empty($start_date) || !empty($end_date)): ?>
                    <a href="?page=report_attendance" style="padding: 5px 15px; margin-top: 18px; background: #6c757d; color: white; text-decoration: none; border-radius: 3px; display: inline-block;">Reset</a>
                <?php endif; ?>
            </form>
            
            <!-- Export Button -->
<?php
$export_url = "export_excel.php";

$params = [];

if (!empty($start_date)) {
    $params[] = "start_date=".$start_date;
}

if (!empty($end_date)) {
    $params[] = "end_date=".$end_date;
}

if (!empty($params)) {
    $export_url .= "?" . implode("&", $params);
}
?>
<a href="<?php echo $export_url; ?>" 
   onclick="downloadExcel(event,this.href)"
   class="btn-excel"
   style="color:white;padding:10px 15px;background:#1d6f42;border-radius:4px;text-decoration:none;">
📂 Export Excel
</a>
        </div>
    </div>
    


<h3 style="margin-top:30px">Rekap Kehadiran Per User</h3>

<div style="overflow-x:auto;margin-bottom:30px">

<table style="width:100%;border-collapse:collapse;font-size:0.9rem">

<thead>
<tr style="background:#e0e0e0;color:#333">
<th>No</th>
<th>User</th>
<th>Offline</th>
<th>Online</th>
<th>Total Hari</th>
<th>Persentase Kehadiran</th>
</tr>
</thead>

<tbody>

<?php
$no=1;

$periode_hari = 0;

if(!empty($start_date) && !empty($end_date)){
$periode_hari = (strtotime($end_date) - strtotime($start_date))/86400 + 1;
}
?>

<?php foreach($summary as $row): ?>

<tr style="border-bottom:1px solid #eee">

<td style="text-align:center"><?php echo $no++; ?></td>

<td>
<strong><?php echo htmlspecialchars($row['username']); ?></strong>
</td>

<td style="text-align:left;padding-left:15px">
<?php echo $row['hari_offline']; ?> hari
</td>

<td style="text-align:left;padding-left:15px">
<?php echo $row['hari_online']; ?> hari
</td>

<td style="text-align:left;padding-left:15px">
<strong><?php echo $row['total_hari_masuk']; ?></strong>
</td>

<td style="text-align:center">

<?php
if($periode_hari>0){

$persen = ($row['total_hari_masuk']/$periode_hari)*100;

echo "<strong>".round($persen,1)."%</strong>";

}else{

echo "-";

}
?>

</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

    
    <?php if (count($attendance) > 0): ?>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; margin-top: 1rem; font-size: 0.9rem;">
<thead>
<tr style="background:#f5f5f5;">
<th>No</th>
<th>User</th>
<th>Tanggal Absen</th>
<th>Jam Absen</th>
<th>Mode Absensi</th>
<th>Jumlah Kehadiran</th>
</tr>
</thead>
                <tbody>
                    <?php $counter = 1; ?>
                    <?php foreach ($attendance as $record): ?>
<tr>
<td style="text-align:center"><?php echo $counter; ?></td>

<td>
<strong><?php echo htmlspecialchars($record['username']); ?></strong>
</td>

<td>
<?php echo date('d-m-Y', strtotime($record['tanggal_absen'])); ?>
</td>

<td>
<?php echo $record['jam_absen']; ?>
</td>

<td style="text-align:center">

<?php
if($record['mode_absensi']=="ONLINE"){
echo "<span style='color:blue;font-weight:bold'>ONLINE</span>";
}else{
echo "<span style='color:green;font-weight:bold'>OFFLINE</span>";
}
?>

</td>

<td style="text-align:center">
<strong><?php echo $record['jumlah_kehadiran']; ?></strong>
</td>

</tr>
                    <?php $counter++; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Summary -->
        <div style="margin-top: 20px; padding: 15px; background: #e8f5e8; border-radius: 4px;">
            <h4>Ringkasan Data</h4>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; margin-top: 10px;">
                <div>
                    <strong>Total Record:</strong> <?php echo count($attendance); ?>
                </div>

            </div>
        </div>
        
    <?php else: ?>
        <div style="text-align: center; padding: 60px 20px; color: #666;">
            <div style="font-size: 4rem; margin-bottom: 20px;">ðŸ“·</div>
            <h3 style="color: #6c757d; margin-bottom: 10px;">Belum ada data absensi</h3>
            <p>Tidak ada record absensi yang ditemukan.</p>
            <?php if (!empty($start_date) || !empty($end_date)): ?>
                <p><small>Coba ubah filter tanggal atau <a href="?page=report_attendance" style="color: #0366d6;">reset filter</a>.</small></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function showImage(src) {
    // Create modal for image preview
    const modal = document.createElement('div');
    modal.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.8);
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 1000;
        cursor: pointer;
    `;
    
    const img = document.createElement('img');
    img.src = src;
    img.style.cssText = `
        max-width: 90%;
        max-height: 90%;
        border-radius: 8px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.5);
    `;
    
    modal.appendChild(img);
    modal.onclick = function() {
        document.body.removeChild(modal);
    };
    
    document.body.appendChild(modal);
}

// Add keyboard support for modal
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.querySelector('div[style*="position: fixed"]');
        if (modal) {
            document.body.removeChild(modal);
        }
    }
});
</script>
<style>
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

<script>

function downloadExcel(e,url){

e.preventDefault();

/* buat iframe tersembunyi */
let iframe = document.createElement("iframe");
iframe.style.display = "none";
iframe.src = url;

document.body.appendChild(iframe);

/* popup sukses */
setTimeout(function(){
alert("Download Laporan Kehadiran - SUKSES");
},1000);

}

</script>
<div class="dashboard-footer">
2026 © Powered by <b>KONSULTIES</b>
</div>