<?php
session_start();
require '../db.php';
header('Content-Type: application/json');

if(!isset($_SESSION['user_id']) || $_SESSION['role'] === 'Viewer'){ 
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']); exit; 
}

$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['id']) && isset($data['action'])) {
    $id = intval($data['id']);

    if ($data['action'] === 'save') {
        $floor_id = intval($data['floor_id']);
        $x = floatval($data['x']);
        $y = floatval($data['y']);
        $stmt = $conn->prepare("UPDATE devices SET floor_id = ?, map_x = ?, map_y = ? WHERE id = ?");
        $stmt->bind_param("iddi", $floor_id, $x, $y, $id);
    } else if ($data['action'] === 'remove') {
        $stmt = $conn->prepare("UPDATE devices SET floor_id = NULL, map_x = NULL, map_y = NULL WHERE id = ?");
        $stmt->bind_param("i", $id);
    }

    if($stmt->execute()) echo json_encode(['status' => 'success']);
    else echo json_encode(['status' => 'error']);
}
?>