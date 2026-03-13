<?php
header('Content-Type: application/json');
$servername = "localhost";
$username = "ppkn7254__adm1n_smk";
$password = "050402Fb";
$dbname = "ppkn7254_smkppkkps";

$conn = new mysqli($servername, $username, $password, $dbname);

$query = isset($_GET['q']) ? $_GET['q'] : '';

$stmt = $conn->prepare("SELECT nama_konseli FROM clients WHERE nama_konseli LIKE CONCAT('%', ?, '%') LIMIT 10");
$stmt->bind_param("s", $query);
$stmt->execute();
$result = $stmt->get_result();

$results = [];
while ($row = $result->fetch_assoc()) {
    $results[] = $row;
}

echo json_encode($results);

$stmt->close();
$conn->close();
?>