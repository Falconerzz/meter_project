<?php
error_reporting(0); 
session_start();
require '../db.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$id = isset($data['id']) ? intval($data['id']) : 0;

if($id > 0) {
    $stmt = $conn->query("SELECT name, location, ip_address, port, mode, status as old_status FROM devices WHERE id = $id");
    
    if($stmt && $stmt->num_rows > 0) {
        $device = $stmt->fetch_assoc();
        $old_status = $device['old_status']; 
        
        if (strtolower($device['mode'] ?? '') === 'mock') {
            $live_status = 'Online';
        } else {
            $ip = $device['ip_address'];
            $port = intval($device['port']);
            $timeout = 1; 
            
            $socket = @fsockopen($ip, $port, $errno, $errstr, $timeout);
            if ($socket) {
                $live_status = 'Online';
                fclose($socket);
            } else {
                $live_status = 'Offline';
            }
        }

        // 🚨 ตรวจจับการเปลี่ยนแปลงและบันทึก Log ลงตารางใหม่ system_logs
        if ($old_status !== null && $old_status !== '' && $old_status !== $live_status) {
            
            // กำหนดประเภท Log
            $log_type = ($live_status === 'Online') ? 'INFO' : 'ERROR';
            $log_msg = ($live_status === 'Online') ? "เชื่อมต่อสำเร็จ (Back Online)" : "สัญญาณขาดหาย (Offline)";
            
            // ⭐️ บันทึกลงตาราง system_logs
            @$conn->query("INSERT INTO system_logs (log_type, device_id, message) VALUES ('$log_type', $id, '$log_msg')");

            // ดึง Token ส่ง Telegram
            $user = $conn->query("SELECT * FROM users LIMIT 1")->fetch_assoc();
            $token = $user['telegram_token'] ?? '';
            $chat_id = $user['telegram_chat_id'] ?? '';
            
            if (!empty($token) && !empty($chat_id)) {
                if ($live_status === 'Online') {
                    $msg = "✅ <b>[BMS Network] อุปกรณ์กลับมาออนไลน์!</b>\n";
                    $status_text = "🟢 พร้อมใช้งาน (Online)";
                } else {
                    $msg = "🔴 <b>[BMS Network] อุปกรณ์ขาดการติดต่อ!</b>\n";
                    $status_text = "❌ ออฟไลน์ (Offline)";
                }
                
                $msg .= "--------------------------------------\n";
                $msg .= "📟 <b>อุปกรณ์:</b> " . htmlspecialchars($device['name'] ?? '') . "\n";
                $msg .= "📍 <b>สถานที่:</b> " . htmlspecialchars($device['location'] ?? 'ไม่ระบุ') . "\n";
                $msg .= "🔌 <b>สถานะ:</b> " . $status_text . "\n";
                $msg .= "🕒 <b>เวลา:</b> " . date('Y-m-d H:i:s');
                
                $url = "https://api.telegram.org/bot$token/sendMessage";
                $post_params = ['chat_id' => $chat_id, 'text' => $msg, 'parse_mode' => 'HTML'];
                $options = [ 'http' => [ 'header' => "Content-type: application/x-www-form-urlencoded\r\n", 'method' => 'POST', 'content' => http_build_query($post_params) ] ];
                $context = stream_context_create($options);
                @file_get_contents($url, false, $context);
            }
        }

        // อัปเดตตาราง Database
        if ($live_status === 'Online') {
            @$conn->query("UPDATE devices SET status = '$live_status', last_seen = CURRENT_TIMESTAMP WHERE id = $id");
        } else {
            @$conn->query("UPDATE devices SET status = '$live_status' WHERE id = $id");
        }

        echo json_encode(['status' => 'success', 'id' => $id, 'live_status' => $live_status]);
        exit;
    }
}
echo json_encode(['status' => 'error', 'message' => 'Invalid Device ID']);
?>