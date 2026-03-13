<?php
session_start();

// Allow users with role "user" or "reception" to enter
if (!isset($_SESSION['logged_in']) || ($_SESSION['role'] !== 'user' && $_SESSION['role'] !== 'reception')) {
    header("Location: index.html");
    exit();
}

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Menu User</title>

<style>
body{
    font-family: system-ui;
    background:#f5f5f5;
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
}

.container{
    background:white;
    padding:40px;
    border-radius:10px;
    box-shadow:0 5px 20px rgba(0,0,0,0.1);
    text-align:center;
    width:400px;
}

h2{
    margin-bottom:25px;
}

.menu-btn{
    display:block;
    width:100%;
    margin:10px 0;
    padding:15px;
    font-size:16px;
    border:none;
    border-radius:6px;
    cursor:pointer;
    background:#0366d6;
    color:white;
    transition:.3s;
}

.menu-btn:hover{
    background:#024ea2;
}
</style>
</head>

<body>

<div class="container">

<h2>Menu User</h2>

<button class="menu-btn" onclick="location.href='client.php'">
Data Client
</button>

<button class="menu-btn" onclick="location.href='konseling.php'">
Konseling
</button>

<button class="menu-btn" onclick="location.href='testing3.php'">
Testing 3
</button>

<br><br>

<button class="menu-btn" style="background:#dc3545"
onclick="location.href='logout.php'">
Logout
</button>

</div>

</body>
</html>