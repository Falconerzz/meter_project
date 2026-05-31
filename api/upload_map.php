<?php
session_start();
require '../db.php';
header('Content-Type: application/json');

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin'){ 
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized Access']); 
    exit; 
}

if (isset($_FILES['map_image']) && $_FILES['map_image']['error'] === 0) {
    $ext = strtolower(pathinfo($_FILES['map_image']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    
    if(!in_array($ext, $allowed)) {
        echo json_encode(['status' => 'error', 'message' => 'รองรับเฉพาะไฟล์รูปภาพ JPG, PNG, WEBP เท่านั้น']);
        exit;
    }

    // สร้างชื่อไฟล์ใหม่เพื่อป้องกันชื่อซ้ำ
    $filename = 'floorplan_' . time() . '.' . $ext;
    $upload_path = '../assets/uploads/' . $filename;

    if(move_uploaded_file($_FILES['map_image']['tmp_name'], $upload_path)) {
        
        // ลบรูปเก่าทิ้งก่อน (ถ้ามี)
        $old = $conn->query("SELECT setting_value FROM system_settings WHERE setting_key = 'floor_plan_image'")->fetch_assoc();
        if($old && !empty($old['setting_value']) && file_exists('../assets/uploads/' . $old['setting_value'])) {
            unlink('../assets/uploads/' . $old['setting_value']);
        }

        // อัปเดตชื่อรูปภาพลงฐานข้อมูล (Upsert)
        $conn->query("INSERT INTO system_settings (setting_key, setting_value) VALUES ('floor_plan_image', '$filename') ON DUPLICATE KEY UPDATE setting_value = '$filename'");
        
        echo json_encode(['status' => 'success', 'filename' => $filename]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถอัปโหลดไฟล์ได้']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'ไม่พบไฟล์รูปภาพ']);
}
?>