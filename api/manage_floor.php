<?php
session_start();
require '../db.php';
header('Content-Type: application/json');

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin'){ 
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized Access']); exit; 
}

$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['action'])) {
    
    // 1. เพิ่มชั้นใหม่
    if ($data['action'] === 'add' && !empty($data['name'])) {
        $name = $conn->real_escape_string($data['name']);
        $conn->query("INSERT INTO floors (name) VALUES ('$name')");
        echo json_encode(['status' => 'success', 'new_id' => $conn->insert_id]);
        
    } 
    // 2. แก้ไขชื่อชั้น
    else if ($data['action'] === 'edit' && isset($data['id']) && !empty($data['name'])) {
        $id = intval($data['id']);
        $name = $conn->real_escape_string($data['name']);
        $conn->query("UPDATE floors SET name = '$name' WHERE id = $id");
        echo json_encode(['status' => 'success']);

    } 
    // 3. ลบชั้น
    else if ($data['action'] === 'delete' && isset($data['id'])) {
        $id = intval($data['id']);
        // ลบชั้นทิ้ง
        $conn->query("DELETE FROM floors WHERE id = $id");
        // อุปกรณ์ที่อยู่ชั้นนี้ ให้เด้งพิกัดกลับไปเป็น NULL
        $conn->query("UPDATE devices SET floor_id = NULL, map_x = NULL, map_y = NULL WHERE floor_id = $id");
        echo json_encode(['status' => 'success']);
    }
}
?>