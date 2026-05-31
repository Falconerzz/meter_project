<?php
session_start();
require '../db.php';
header('Content-Type: application/json');

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin'){ 
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized Access']); exit; 
}

$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['id']) && isset($data['plan_data'])) {
    $id = intval($data['id']);
    $plan_data = $conn->real_escape_string($data['plan_data']);

    $sql = "UPDATE floors SET floor_plan_data = '$plan_data' WHERE id = $id";
    if($conn->query($sql)) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'DB Error']);
    }
}
?>