<?php
session_start();
require '../db.php';
header('Content-Type: application/json');

// เช็คสิทธิ์ ต้องเป็น Admin เท่านั้นถึงจะเซฟได้
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin'){ 
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized Access']); 
    exit; 
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $username = $conn->real_escape_string(trim($_POST['username']));
    $password = $_POST['password'];
    $role = $conn->real_escape_string($_POST['role']);

    // เช็คว่าชื่อซ้ำไหม (ไม่นับตัวเอง)
    $check = $conn->query("SELECT id FROM users WHERE username = '$username' AND id != $id");
    if($check->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'ชื่อผู้ใช้งาน (Username) นี้มีในระบบแล้ว!']);
        exit;
    }

    if ($id > 0) {
        // กรณีแก้ไข (Update)
        if(!empty($password)) {
            // ถ้ากรอกรหัสผ่านใหม่มา ให้เปลี่ยนด้วย
            $stmt = $conn->prepare("UPDATE users SET username=?, password=?, role=? WHERE id=?");
            $stmt->bind_param("sssi", $username, $password, $role, $id);
        } else {
            // ถ้าไม่กรอกรหัส ให้เปลี่ยนแค่ชื่อกับสิทธิ์
            $stmt = $conn->prepare("UPDATE users SET username=?, role=? WHERE id=?");
            $stmt->bind_param("ssi", $username, $role, $id);
        }
    } else {
        // กรณีเพิ่มใหม่ (Insert)
        $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $password, $role);
    }

    if($stmt->execute()) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database Error: '.$conn->error]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Request']);
}
?>