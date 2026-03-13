<?php
session_start();

// Hanya role user yang boleh akses
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'reception') {
    header("Location: index.html");
    exit();
}

$servername = "localhost";
$username = "ppkn7254__adm1n_smk";
$password = "050402Fb";
$dbname = "ppkn7254_smkppkkps";

$conn = new mysqli($servername, $username, $password, $dbname);


$current_user = isset($_SESSION['username']) ? $_SESSION['username'] : 'unknown';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

/* =========================
   GENERATE NOMOR INDUK
========================= */
$sql = "SELECT no_induk FROM clients ORDER BY no_induk DESC LIMIT 1";
$result = $conn->query($sql);
$no_induk = "C00001";

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $last_no_induk = substr($row['no_induk'], 1);
    $no_induk = "C" . str_pad($last_no_induk + 1, 5, "0", STR_PAD_LEFT);
}

/* =========================
   AMBIL DATA KONSELOR DARI USERS
========================= */
$konselor = [];
$userQuery = "SELECT username FROM users 
              WHERE role NOT IN ('admin','user','reception')";
$userResult = $conn->query($userQuery);

if ($userResult && $userResult->num_rows > 0) {
    while ($row = $userResult->fetch_assoc()) {
        $konselor[] = $row['username'];
    }
}

$success_popup = false;
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success_popup = true;
}


$menu = isset($_GET['menu']) ? $_GET['menu'] : 'tambah';


/* =========================
   VALIDASI AKSES ADMIN UNTUK EDIT & HAPUS
========================= */

if(($menu == 'edit' || $menu == 'hapus') && !isset($_SESSION['admin_verified'])){

    if(isset($_POST['admin_login'])){

        $admin_user = $_POST['admin_username'];
        $admin_pass = $_POST['admin_password'];

        $stmt = $conn->prepare("SELECT * FROM users WHERE username=? AND role='admin' LIMIT 1");
        $stmt->bind_param("s",$admin_user);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows > 0){
            $admin = $result->fetch_assoc();

            // Jika password masih plain text
            if(password_verify($admin_pass, $admin['password'])){
                $_SESSION['admin_verified'] = true;
                header("Location: client.php?menu=".$menu);
                exit();
            }
        }

        $admin_error = "Username atau password admin salah.";
    }
}





/* RESET VERIFIKASI ADMIN JIKA MASUK MENU TAMBAH */
if($menu == 'tambah'){
    unset($_SESSION['admin_verified']);
}


/* =========================
   PROSES UPDATE + AUDIT
========================= */
if(isset($_POST['update_client'])){

    $stmt = $conn->prepare("UPDATE clients SET 
        nama_konseli=?, 
        no_ktp=?, 
        tgl_lahir=?, 
        agama=?, 
        handphone=?, 
        alamat=?, 
        pendidikan=?, 
        pekerjaan=?, 
        tanggal_datang=?, 
        lama_baru=?, 
        nama_konselor=?,
        updated_by=?,
        updated_at=NOW()
        WHERE no_induk=?");

    $stmt->bind_param("sssssssssssss",
        $_POST['nama_konseli'],
        $_POST['no_ktp'],
        $_POST['tgl_lahir'],
        $_POST['agama'],
        $_POST['handphone'],
        $_POST['alamat'],
        $_POST['pendidikan'],
        $_POST['pekerjaan'],
        $_POST['tanggal_datang'],
        $_POST['lama_baru'],
        $_POST['nama_konselor'],
        $current_user,
        $_POST['no_induk']
    );

    $stmt->execute();

    header("Location: client.php?menu=edit&updated=1");
    exit();
}

/* =========================
   PROSES DELETE + AUDIT (SOFT DELETE)
========================= */
if(isset($_GET['delete'])){

    $id = $_GET['delete'];

    $stmt = $conn->prepare("UPDATE clients 
                            SET deleted_at = NOW(),
                                deleted_by = ?
                            WHERE no_induk = ?");

    $stmt->bind_param("ss",$current_user,$id);
    $stmt->execute();

    header("Location: client.php?menu=hapus&deleted=1");
    exit();
}




?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Input Data Klien</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="images/logo1.png">
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
/* STYLE TETAP SAMA SEPERTI VERSI ANDA */
body{
    font-family:'Roboto',sans-serif;
    margin:0;
    background:linear-gradient(135deg,#0f4c81,#1e3a8a);
}
.header{
    background:white;
    padding:30px 20px 15px 20px;
    text-align:center;
    box-shadow:0 5px 15px rgba(0,0,0,0.1);
}
.logo{height:100px;margin-bottom:10px;}
.system-title{
    font-size:22px;
    font-weight:700;
    color:#1e3a8a;
    margin-bottom:15px;
}
.navbar{
    display:flex;
    justify-content:center;
    gap:35px;
    padding-bottom:15px;
}
.navbar a{
    text-decoration:none;
    color:#1e3a8a;
    font-weight:600;
    font-size:14px;
    padding:8px 18px;
    border-radius:6px;
}
.navbar a:hover{
    background:#1e3a8a;
    color:white;
}
.wrapper{
    max-width:1100px;
    margin:50px auto;
    padding:0 20px;
}
.card{
    background:white;
    padding:45px;
    border-radius:15px;
    box-shadow:0 20px 40px rgba(0,0,0,0.15);
}
h2{
    text-align:center;
    margin-bottom:35px;
    color:#1e3a8a;
}
.form-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:22px 30px;
}
.form-group{display:flex;flex-direction:column; position:relative;}
.form-label{
    font-weight:600;
    font-size:14px;
    margin-bottom:4px;
}
input,select,textarea{
    padding:10px 12px;
    border-radius:6px;
    border:1px solid #cbd5e1;
    font-size:14px;
}
.full-width{grid-column:1 / 3;}
button{
    grid-column:1 / 3;
    padding:14px;
    border:none;
    border-radius:6px;
    background:#1e3a8a;
    color:white;
    font-weight:600;
    cursor:pointer;
}
button:hover{background:#0f4c81;}
.success-msg{text-align:center;color:green;margin-bottom:20px;}
.footer{text-align:center;padding:25px;color:white;}

input,
select,
textarea{
width:100%;
box-sizing:border-box;
}


@media(max-width:768px){

/* header */
.header{
padding:20px 10px;
}

.logo{
height:70px;
}

.system-title{
font-size:16px;
}

/* navbar menjadi wrap */
.navbar{
flex-wrap:wrap;
gap:10px;
}

.navbar a{
font-size:13px;
padding:6px 12px;
}

/* wrapper */
.wrapper{
margin:20px auto;
padding:0 12px;
}

/* card */
.card{
padding:20px;
}

/* form */
.form-grid{
grid-template-columns:1fr;
gap:15px;
}

.full-width{
grid-column:1;
}

button{
grid-column:1;
padding:12px;
}

/* tabel agar tidak keluar layar */
table{
    width:100%;
display:block;
overflow-x:auto;
white-space:nowrap;
}

/* modal edit */
.modal-content{
width:95%;
margin:20px auto;
padding:20px;
}

/* input lebih nyaman di hp */
input,select,textarea{
font-size:16px;
}

/* search box */
.search-box{
font-size:16px;
}

/* suggest box */
.suggest-box{
max-height:120px;
}

}
.error-msg{
    color:red;
    font-size:12px;
    display:none;
}


table{
    width:100%;
    border-collapse:collapse;
    margin-top:20px;
}

th, td{
    text-align:left;
    padding:10px 12px;
}

th{
    background:#1e3a8a;
    color:white;
    font-weight:600;
}

tr{
    border-bottom:1px solid #e2e8f0;
}

tr:hover{
    background:#f8fafc;
}

.search-box{
    width:100%;
    max-width:100%;
    box-sizing:border-box;
    padding:10px 12px;
    border-radius:6px;
    border:1px solid #cbd5e1;
    margin-bottom:15px;
    font-size:14px;
}

.suggest-box{
    display:none;
    background:white;
    border:1px solid #cbd5e1;
    max-height:150px;
    overflow-y:auto;
    position:absolute;
    z-index:999;
    width:100%;
    border-radius:6px;
    box-shadow:0 4px 10px rgba(0,0,0,0.08);
}

.suggest-item{
    padding:8px 10px;
    cursor:pointer;
}

.suggest-item:hover{
    background:#f1f5f9;
}

.popup{
    display:none;
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,0.4);
    justify-content:center;
    align-items:center;
}

.popup-content{
    background:white;
    padding:25px;
    border-radius:8px;
    text-align:center;
    min-width:250px;
}

.popup-content button{
    margin-top:15px;
    padding:8px 20px;
    border:none;
    background:#2563eb;
    color:white;
    border-radius:5px;
    cursor:pointer;
}

/* =========================
   MODAL EDIT (DESKTOP)
========================= */

.modal{
display:none;
position:fixed;
z-index:1000;
left:0;
top:0;
width:100%;
height:100%;
background:rgba(0,0,0,0.5);
overflow:auto;
}

.modal-content{
background:white;
width:700px;
max-width:90%;
margin:60px auto;
padding:30px;
border-radius:10px;
position:relative;
}

/* =========================
   MODAL MOBILE
========================= */

@media(max-width:768px){

.modal-content{
width:95%;
margin:20px auto;
padding:20px;
}

/* form popup jadi 1 kolom */
.modal-content .form-grid{
grid-template-columns:1fr;
}

}

.close-btn{
    position:absolute;
    right:15px;
    top:10px;
    font-size:22px;
    font-weight:bold;
    cursor:pointer;
}

</style>
</head>

<body>

<div class="header">
    <img src="images/logo.png" class="logo">
    <div class="system-title">Sistem Manajemen Konseling</div>
    <div class="system-title">Form Data Client</div>    
    <div class="navbar">
    <a href="client.php?menu=tambah">Tambah</a>
    <a href="client.php?menu=edit">Edit</a>
    <a href="client.php?menu=hapus">Hapus</a>
    <a href="logout.php?from=client">Kembali</a>
    </div>
</div>

<div class="wrapper">
<div class="card">

<?php echo $success_message; ?>


<?php if(($menu == 'edit' || $menu == 'hapus') && !isset($_SESSION['admin_verified'])): ?>

<h2>Verifikasi Admin</h2>

<?php if(isset($admin_error)): ?>
<p class="error-msg" style="display:block;text-align:center;"><?php echo $admin_error; ?></p>
<?php endif; ?>

<form method="POST" style="max-width:400px;margin:0 auto;">
    <div class="form-group">
        <label class="form-label">Username Admin</label>
        <input type="text" name="admin_username" required>
    </div>

    <div class="form-group">
        <label class="form-label">Password Admin</label>
        <input type="password" name="admin_password" required>
    </div>

    <button type="submit" name="admin_login">Verifikasi</button>
</form>

<?php else: ?>



<?php if($menu == 'tambah'): ?>




<form action="save_client_data.php" method="POST" id="clientForm">
    
    
    

<div class="form-grid">

<div class="form-group">
<label class="form-label">Nomor Induk</label>
<input type="text" name="no_induk" value="<?php echo $no_induk; ?>" readonly>
</div>

<div class="form-group">
<label class="form-label">Nama Konseli</label>
<input type="text" name="nama_konseli" id="nama_konseli" autocomplete="off" required>
<div id="nama_suggest" class="suggest-box"></div>
</div>

<div class="form-group">
<label class="form-label">Nomor KTP</label>
<input type="text" name="no_ktp" id="no_ktp" autocomplete="off" required>
<span class="error-msg" id="ktpError">Nomor KTP harus angka</span>
<div id="ktp_suggest" class="suggest-box"></div>
</div>

<div class="form-group">
<label class="form-label">Tanggal Lahir</label>
<input type="date" name="tgl_lahir" required>
</div>

<div class="form-group">
<label class="form-label">Agama</label>
<select name="agama" required>
    <option value="">-- Pilih Agama --</option>
    <option value="KATOLIK">KATOLIK</option>
    <option value="KRISTEN">KRISTEN</option>
    <option value="ISLAM">ISLAM</option>
    <option value="BUDHA">BUDHA</option>
    <option value="HINDU">HINDU</option>
    <option value="KONG HU CU">KONG HU CU</option>
    <option value="LAIN-LAIN">LAIN-LAIN</option>
</select>
</div>

<div class="form-group">
<label class="form-label">Nomor Handphone</label>
<input type="text" name="handphone" id="handphone" required>
<span class="error-msg" id="hpError">Nomor Handphone harus angka</span>
</div>

<div class="form-group full-width">
<label class="form-label">Alamat</label>
<textarea name="alamat" required></textarea>
</div>

<div class="form-group">
<label class="form-label">Pendidikan Terakhir</label>
<input type="text" name="pendidikan" required>
</div>

<div class="form-group">
<label class="form-label">Pekerjaan</label>
<input type="text" name="pekerjaan" required>
</div>

<div class="form-group">
<label class="form-label">Tanggal Datang</label>
<input type="date" name="tanggal_datang" required>
</div>

<div class="form-group">
<label class="form-label">Gender</label>
<select name="lama_baru" required>
<option value="Pria">Pria</option>
<option value="Wanita">Wanita</option>
</select>
</div>

<div class="form-group full-width">
<label class="form-label">Nama Konselor</label>
<select name="nama_konselor" required>
<option value="">-- Pilih Konselor --</option>
<?php foreach($konselor as $k): ?>
<option value="<?php echo $k; ?>"><?php echo $k; ?></option>
<?php endforeach; ?>
</select>
</div>

<button type="submit">Simpan Data</button>

</div>




</form>

<?php elseif($menu == 'edit'): ?>

<h2>Edit Data Konseli</h2>

<?php if(isset($_GET['updated'])): ?>
<p class="success-msg">Data berhasil diperbarui.</p>
<?php endif; ?>

<?php
$result = $conn->query("SELECT * FROM clients WHERE deleted_at IS NULL ORDER BY no_induk DESC");
?>

<input type="text" id="searchEdit" class="search-box" placeholder="Cari nama konseli...">


<table id="editTable">
<tr>
    <th>No Induk</th>
    <th>Nama</th>
    <th>Aksi</th>
</tr>

<?php while($row = $result->fetch_assoc()): ?>
<tr style="border-bottom:1px solid #ccc;">
    <td style="padding:8px;"><?php echo $row['no_induk']; ?></td>
    <td><?php echo $row['nama_konseli']; ?></td>
    <td>
        <a href="client.php?menu=edit&id=<?php echo $row['no_induk']; ?>#editModal" 
   style="color:blue;">Edit</a>
    </td>
</tr>
<?php endwhile; ?>
</table>

<?php
if(isset($_GET['id'])){
    $id = $_GET['id'];
    $data = $conn->query("SELECT * FROM clients WHERE no_induk='$id'")->fetch_assoc();
?>

<div id="editModal" class="modal">

<div class="modal-content">

<span class="close-btn" onclick="closeModal()">&times;</span>

<h3>Edit Konseli: <?php echo $data['nama_konseli']; ?></h3>

<form method="POST">

<input type="hidden" name="no_induk" value="<?php echo $data['no_induk']; ?>">

<div class="form-grid">

<?php
// Field selain agama
$fields = ['nama_konseli','no_ktp','tgl_lahir','handphone',
           'alamat','pendidikan','pekerjaan','tanggal_datang'];
foreach($fields as $f):
?>
<div class="form-group">
<label class="form-label"><?php echo ucfirst(str_replace("_"," ",$f)); ?></label>
<input type="text" name="<?php echo $f; ?>" 
value="<?php echo $data[$f]; ?>" required>
</div>
<?php endforeach; ?>

<!-- Field Agama di luar loop, pakai select -->
<div class="form-group">
<label class="form-label">Agama</label>
<select name="agama" required>
    <?php
    $agamaOptions = ['KATOLIK','KRISTEN','ISLAM','BUDHA','HINDU','KONG HU CU','LAIN-LAIN'];
    foreach($agamaOptions as $a){
        $selected = ($data['agama'] == $a) ? "selected" : "";
        echo "<option value=\"$a\" $selected>$a</option>";
    }
    ?>
</select>
</div>

<div class="form-group">
<label class="form-label">Gender</label>
<select name="lama_baru">
<option value="Pria" <?php if($data['lama_baru']=="Pria") echo "selected"; ?>>Pria</option>
<option value="Wanita" <?php if($data['lama_baru']=="Wanita") echo "selected"; ?>>Wanita</option>
</select>
</div>

<div class="form-group">
<label class="form-label">Nama Konselor</label>
<select name="nama_konselor">
<?php foreach($konselor as $k): ?>
<option value="<?php echo $k; ?>" 
<?php if($data['nama_konselor']==$k) echo "selected"; ?>>
<?php echo $k; ?>
</option>
<?php endforeach; ?>
</select>
</div>

<button type="submit" name="update_client">Update Data</button>

</div>
</form>

</div>
</div>

<?php } ?>

<?php elseif($menu == 'hapus'): ?>

<h2>Hapus Data Konseli</h2>

<?php if(isset($_GET['deleted'])): ?>
<p class="success-msg">Data berhasil dihapus.</p>
<?php endif; ?>

<?php
$result = $conn->query("SELECT no_induk,nama_konseli 
FROM clients 
WHERE deleted_at IS NULL
ORDER BY no_induk DESC");
?>

<input type="text" id="searchDelete" class="search-box" placeholder="Cari nama konseli...">

<table id="deleteTable" class="table-danger">
<tr>
    <th>No Induk</th>
    <th>Nama</th>
    <th>Aksi</th>
</tr>

<?php while($row = $result->fetch_assoc()): ?>
<tr style="border-bottom:1px solid #ccc;">
    <td style="padding:8px;"><?php echo $row['no_induk']; ?></td>
    <td><?php echo $row['nama_konseli']; ?></td>
    <td>
        <a href="client.php?menu=hapus&delete=<?php echo $row['no_induk']; ?>"
           onclick="return confirm('Yakin ingin menghapus data ini?')"
           style="color:red;font-weight:bold;">Hapus</a>
    </td>
</tr>
<?php endwhile; ?>
</table>

<?php endif; ?>


<?php endif; ?>

</div>
</div>


<div class="footer">
2026 &copy; Powered by <strong>KONSULTIES</strong>
</div>

<script>
document.getElementById("clientForm").addEventListener("submit", function(e){

    let ktp = document.getElementById("no_ktp").value;
    let hp  = document.getElementById("handphone").value;

    let ktpValid = /^\d+$/.test(ktp);
    let hpValid  = /^\d+$/.test(hp);

    document.getElementById("ktpError").style.display = ktpValid ? "none" : "block";
    document.getElementById("hpError").style.display  = hpValid ? "none" : "block";

    if(!ktpValid || !hpValid){
        e.preventDefault();
    }
});
</script>


<?php $conn->close(); ?>




<script>
function tableSearch(inputId, tableId){
    const input = document.getElementById(inputId);
    const table = document.getElementById(tableId);

    if(!input || !table) return;

    input.addEventListener("keyup", function(){
        let filter = input.value.toLowerCase();
        let rows = table.getElementsByTagName("tr");

        for(let i=1; i<rows.length; i++){
            let cells = rows[i].getElementsByTagName("td");
            if(cells.length > 0){
                let text = cells[1].textContent.toLowerCase(); // kolom nama
                rows[i].style.display = text.includes(filter) ? "" : "none";
            }
        }
    });
}

tableSearch("searchEdit","editTable");
tableSearch("searchDelete","deleteTable");
</script>

<script>

function realtimeSearch(inputId, suggestId, url, field){

    const input = document.getElementById(inputId);
    const box = document.getElementById(suggestId);

    if(!input) return;

    input.addEventListener("keyup", function(){

        let val = this.value;

        if(val.length < 1){
            box.innerHTML = "";
            box.style.display = "none";
            return;
        }

        fetch(url + "?q=" + encodeURIComponent(val))
        .then(res => {
    if(!res.ok) throw new Error("Server error");
    return res.json();
})
.then(data => {

    box.innerHTML = "";

    if(data.length === 0){
        box.style.display = "none";
        return;
    }

    box.style.display = "block";

    data.forEach(item => {

        let text = item[field] || Object.values(item)[0];

        let div = document.createElement("div");
        div.className = "suggest-item";
        div.innerText = text;

        div.onclick = function(){
            input.value = text;
            box.innerHTML = "";
            box.style.display = "none";
        };

        box.appendChild(div);

    });

});

    });

}

realtimeSearch("nama_konseli","nama_suggest","search_nama.php","nama_konseli");
realtimeSearch("no_ktp","ktp_suggest","search_ktp.php","no_ktp");

</script>

<!-- POPUP SUKSES -->
<div id="popupSukses" class="popup">
    <div class="popup-content">
        <p>Data klien berhasil disimpan</p>
        <button onclick="tutupPopup()">OK</button>
    </div>
</div>


<script>

function tampilPopup(){
    document.getElementById("popupSukses").style.display = "flex";
}

function tutupPopup(){
    document.getElementById("popupSukses").style.display = "none";
}

</script>

<?php if($success_popup): ?>
<script>
window.onload = function(){
    tampilPopup();
}
</script>
<?php endif; ?>

<script>

function openModal(){
    document.getElementById("editModal").style.display="block";
}

function closeModal(){
    document.getElementById("editModal").style.display="none";
}

window.onclick = function(event){
    let modal = document.getElementById("editModal");
    if(event.target == modal){
        modal.style.display = "none";
    }
}

</script>
<?php if(isset($_GET['id'])): ?>
<script>
window.onload = function(){
    openModal();
}
</script>
<?php endif; ?>
</body>
</html>