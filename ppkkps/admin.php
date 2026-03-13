<?php
session_start();

// Cek authentication dan role
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.html');
    exit();
}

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

$current_page = $_GET['page'] ?? 'dashboard';

// Get statistics for dashboard
if ($current_page === 'dashboard') {
    $total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $total_attendance = $pdo->query("SELECT COUNT(*) FROM attendance_photos")->fetchColumn();
    $today_attendance = $pdo->query("SELECT COUNT(*) FROM attendance_photos WHERE DATE(created_at) = CURDATE()")->fetchColumn();
    
    // Check geolocation status
    $stmt = $pdo->query("SHOW COLUMNS FROM attendance_photos LIKE 'latitude'");
    $has_geolocation = $stmt->rowCount() > 0;
    
    // Get attendance with location count
    $attendance_with_location = 0;
    if ($has_geolocation) {
        $attendance_with_location = $pdo->query("SELECT COUNT(*) FROM attendance_photos WHERE latitude IS NOT NULL AND longitude IS NOT NULL")->fetchColumn();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Sistem Absensi</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="images/logo1.png">
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }

        body { 
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial; 
            background: #f5f5f5; 
            line-height: 1.6;
        }

        /* Header */
.header {
    background: linear-gradient(135deg, #a2cfff 0%, #80bfff 100%);
    color: white;
    padding: 2rem 1rem;
    text-align: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.header img {
    margin-bottom: 0.5rem;
}

.header h1 {
    margin: 0.5rem 0;
    font-size: 1.8rem;
}

        .user-info { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
        }

        /* Navigation */
        .nav { 
            background: #333; 
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
        }

        .nav a { 
            color: white; 
            padding: 1rem 2rem; 
            text-decoration: none; 
            display: block; 
            transition: all 0.3s ease;
            border-bottom: 3px solid transparent;
        }

        .nav a:hover { 
            background: #444; 
        }

        .nav a.active { 
            background: #0366d6; 
            border-bottom-color: #ffd700;
        }

        .dropdown {
            position: relative;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            background-color: #333;
            min-width: 160px;
            z-index: 1;
            border-radius: 6px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .dropdown-content a {
            color: white;
            padding: 1rem;
            text-decoration: none;
            display: block;
            border-bottom: 1px solid #444;
        }

        .dropdown-content a:hover {
            background: #444;
        }

        /* Table Styles */
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 1rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #ddd;
            vertical-align: top;
        }

        th {
            background-color: #f8f9fa;
            font-weight: 600;
        }

        .table-container {
            max-height: 500px;
            overflow-y: auto;
            margin-top: 1rem;
            border-radius: 8px;
            border: 1px solid #ddd;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        input, select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 1rem;
        }

        button {
            padding: 0.75rem 1.5rem;
            background: #0366d6;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        button:hover {
            background: #0256b3;
            transform: translateY(-1px);
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-content input {
            margin-bottom: 1rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }

            .nav {
                flex-direction: column;
            }

            .nav a {
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
<!-- Header -->
<div class="header text-center py-4">
    <!-- Logo -->
    <div>
        <img src="images/logo1.png" alt="Logo" width="80">
    </div>

    <!-- Judul -->
    <h1 class="mt-2 mb-1">Admin Panel - Sistem Absensi</h1>

    <!-- Selamat Datang -->
    <small>Selamat datang, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></small>
</div>

    <!-- Navigation -->
    <div class="nav">
        <a href="?page=dashboard" class="<?php echo $current_page === 'dashboard' ? 'active' : ''; ?>">&#x1F4CA; Dashboard</a>
<a href="#" onclick="requireSuperadmin('users')">👥 Manajemen User</a>
<a href="#" onclick="requireSuperadmin('report_users')">&#x1F465; Laporan User</a>
        <div class="dropdown">
            <a href="#" class="<?php echo $current_page === 'report' ? 'active' : ''; ?>" onclick="toggleDropdown()">&#x1F4CB; Laporan</a>
            <div class="dropdown-content">
                <a href="?page=report_attendance" class="<?php echo $current_page === 'report_attendance' ? 'active' : ''; ?>">Absensi</a>
                <a href="?page=report_konselor" class="<?php echo $current_page === 'report_konselor' ? 'active' : ''; ?>">Konseli per Konselor</a>
                <a href="?page=report_kodeumur" class="<?php echo $current_page === 'report_kodeumur' ? 'active' : ''; ?>">Kode-Umur</a>
            </div>
        </div>
            <!-- Logout -->
    <a href="logout.php" style="color: white; text-decoration: none; background: #dc3545; padding: 0.75rem 1.5rem; border-radius: 6px; font-weight: 600; margin-left: 1rem;">
        Logout
    </a>
    </div>
    
<!-- Modal Superadmin -->
<div id="superadminModal" class="modal">
    <div class="modal-content">
        <h3>Autentikasi Superadmin</h3>
        <form id="superadminForm">
            <div class="form-group">
                <label>Username</label>
                <input type="text" id="superUsername" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" id="superPassword" required>
            </div>
            <button type="submit">Submit</button>
            <button type="button" id="cancelSuperadmin" style="background:#888;">Cancel</button>
        </form>
        <p id="superError" style="color:red; margin-top:1rem; display:none;">Username / Password salah!</p>
    </div>
</div>    
    

    <!-- Main Content -->
    <div class="container">
        <?php
        switch ($current_page) {
            case 'dashboard':
                include 'admin_dashboard.php';
                break;
            case 'users':
                include 'admin_users.php';
                break;
            case 'report_users':
                include 'admin_report_users.php';
                break;
            case 'report_attendance':
                include 'admin_report_attendance.php';
                break;
            case 'report_konselor':
                include 'admin_report_konselor.php';
                break;
            case 'report_kodeumur':
                include 'admin_report_kodeumur.php';
                break;
            default:
                include 'admin_dashboard.php';
        }
        ?>
    </div>




    <script>
        // Fungsi untuk preview gambar
        function showImage(src) {
            const modal = document.createElement('div');
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.9);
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
                border-radius: 10px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            `;
            
            const closeBtn = document.createElement('button');
            closeBtn.textContent = 'Ã¢Å“â€¢';
            closeBtn.style.cssText = `
                position: absolute;
                top: 20px;
                right: 20px;
                background: #dc3545;
                color: white;
                border: none;
                border-radius: 50%;
                width: 40px;
                height: 40px;
                font-size: 1.2rem;
                cursor: pointer;
                z-index: 1001;
            `;
            
            modal.appendChild(img);
            modal.appendChild(closeBtn);
            
            const closeModal = function() {
                document.body.removeChild(modal);
            };
            
            modal.onclick = closeModal;
            closeBtn.onclick = closeModal;
            
            document.body.appendChild(modal);
        }
        
        // Konfirmasi delete
        function confirmDelete(userId, username) {
            if (confirm(`Apakah Anda yakin ingin menghapus user "${username}"?\n\nTindakan ini tidak dapat dibatalkan!`)) {
                // Show loading
                const btn = event.target;
                const originalText = btn.innerHTML;
                btn.innerHTML = '<span class="loading"></span> Menghapus...';
                btn.disabled = true;
                
                setTimeout(() => {
                    window.location.href = `?page=users&action=delete&id=${userId}`;
                }, 1000);
            }
        }
        
        // Keyboard support for modals
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modal = document.querySelector('div[style*="position: fixed"]');
                if (modal) {
                    document.body.removeChild(modal);
                }
            }
        });
        
        // Auto-hide success messages
        setTimeout(function() {
            const successMsg = document.querySelector('[style*="color: green"]');
            if (successMsg) {
                successMsg.style.display = 'none';
            }
        }, 5000);
        
        function toggleDropdown() {
            const dropdownContent = document.querySelector('.dropdown-content');
            dropdownContent.style.display = (dropdownContent.style.display === 'block') ? 'none' : 'block';
        }
        
        
        // Superadmin Hardcoded
const superadminCred = {
    username: 'superadmin',
    password: '050402'
};

let targetPage = '';

function requireSuperadmin(page) {
    targetPage = page; // simpan halaman tujuan
    document.getElementById('superadminModal').style.display = 'flex';
}

document.getElementById('superadminForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const username = document.getElementById('superUsername').value;
    const password = document.getElementById('superPassword').value;

    if (username === superadminCred.username && password === superadminCred.password) {
        document.getElementById('superadminModal').style.display = 'none';
        window.location.href = '?page=' + targetPage; // redirect
    } else {
        document.getElementById('superError').style.display = 'block';
    }
});

document.getElementById('cancelSuperadmin').addEventListener('click', function() {
    document.getElementById('superadminModal').style.display = 'none';
});
        
    </script>
</body>
</html>