<?php
session_start();
require '../db.php';
header('Content-Type: application/json');

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin'){ 
    echo json_encode(['status' => 'error']); exit; 
}

$data = json_decode(file_get_contents('php://input'), true);

if (isset($data['id']) && isset($data['dir'])) {
    $id = intval($data['id']);
    $dir = $data['dir'];

    // ดึงชั้นทั้งหมดมาจัดเรียงใหม่
    $result = $conn->query("SELECT id FROM floors ORDER BY sort_order ASC, id ASC");
    $floors = [];
    while($row = $result->fetch_assoc()) { $floors[] = $row['id']; }

    $index = array_search($id, $floors);
    if ($index !== false) {
        if ($dir === 'up' && $index > 0) {
            // สลับกับตัวบน
            $temp = $floors[$index - 1];
            $floors[$index - 1] = $floors[$index];
            $floors[$index] = $temp;
        } else if ($dir === 'down' && $index < count($floors) - 1) {
            // สลับกับตัวล่าง
            $temp = $floors[$index + 1];
            $floors[$index + 1] = $floors[$index];
            $floors[$index] = $temp;
        }

        // อัปเดตลงฐานข้อมูล
        foreach ($floors as $i => $f_id) {
            $conn->query("UPDATE floors SET sort_order = $i WHERE id = $f_id");
        }
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error']);
    }
}
?>