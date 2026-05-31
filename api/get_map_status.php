<?php
session_start();
require '../db.php';
header('Content-Type: application/json');

$floor_id = isset($_GET['floor_id']) ? intval($_GET['floor_id']) : 0;

$sql = "SELECT id, status FROM devices WHERE floor_id = $floor_id AND map_x IS NOT NULL";
$result = $conn->query($sql);

$devices = [];
if($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $devices[] = ['id' => $row['id'], 'status' => $row['status']];
    }
}
echo json_encode($devices);
?>