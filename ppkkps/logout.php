<?php
session_start();

if (isset($_GET['from']) && $_GET['from'] === 'client') {
    // Logout dari client.php saja, tetap simpan session login
    header('Location: absensi.html');
    exit();
}

// Logout penuh (default)
session_destroy();
header('Location: index.html');
exit();
?>