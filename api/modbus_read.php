<?php
error_reporting(0); // ป้องกัน Error แทรกแซง JSON
session_start();
require '../db.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) { echo json_encode(['status' => 'error', 'message' => 'Invalid input data']); exit; }

$device_id = intval($input['device_id']);
$ip = $input['ip'] ?? '';
$port = intval($input['port'] ?? 502);
$slave_id = intval($input['slave'] ?? 1);
$fc = intval($input['fc'] ?? 3);
$address = intval($input['address'] ?? 0);
$quantity = intval($input['quantity'] ?? 10);

$device = $conn->query("SELECT * FROM devices WHERE id = $device_id")->fetch_assoc();
$user = $conn->query("SELECT * FROM users LIMIT 1")->fetch_assoc();

// ถ้าระงับการรับค่า ไม่อ่านต่อเด็ดขาด
if ($device['is_active'] == 0) { 
    echo json_encode(['status' => 'error', 'message' => 'อุปกรณ์นี้ถูกปิดการรับข้อมูลชั่วคราว']); 
    exit; 
}

$mode = (!empty($device['mode']) && strtolower($device['mode']) === 'mock') ? 'mock' : 'real';
$registers = [];
$byte_count = 0;

if ($mode === 'mock') {
    $alert_min = floatval($device['alert_min'] ?? 0);
    $alert_max = floatval($device['alert_max'] ?? 0);

    for ($i = 0; $i < $quantity; $i++) {
        if (rand(1, 100) > 95) { 
            if ($alert_min > 0) { $registers[] = $alert_min - 10; } 
            else if ($alert_max > 0) { $registers[] = $alert_max + 10; } 
            else { $registers[] = rand(100, 300); }
        } else { 
            if ($alert_min > 0 && $alert_max > 0) {
                $registers[] = rand(intval($alert_min) + 5, intval($alert_max) - 5);
            } else {
                $registers[] = rand(218, 230);
            }
        }
    }
    $byte_count = $quantity * 2;
    $status = 'success';
    usleep(300000); 

} else {
    $timeout = 2; 
    $trans_id = rand(1, 65000);
    $packet = pack("nnnCCnn", $trans_id, 0, 6, $slave_id, $fc, $address, $quantity);
    
    $socket = @fsockopen($ip, $port, $errno, $errstr, $timeout);
    
    if (!$socket) { echo json_encode(["status" => "error", "message" => "Connection failed: $errstr"]); exit; }
    
    stream_set_timeout($socket, $timeout);
    fwrite($socket, $packet);
    $response = fread($socket, 2048);
    fclose($socket);
    
    if (strlen($response) < 9) { echo json_encode(["status" => "error", "message" => "No Response: อุปกรณ์ไม่ส่งข้อมูลกลับ"]); exit; }
    
    $header = unpack("nTrans/nProto/nLen/CUnit/CFunction/CByteCount", substr($response, 0, 9));
    if ($header['Function'] > 0x80) { 
        $exception_code = unpack("C", substr($response, 8, 1))[1];
        echo json_encode(["status" => "error", "message" => "Modbus Exception Code: 0x".dechex($exception_code)]); exit; 
    }
    
    $data_payload = substr($response, 9, $header['ByteCount']);
    $registers = array_values(unpack("n*", $data_payload));
    $byte_count = $header['ByteCount'];
    $status = 'success';
}

@$conn->query("UPDATE devices SET last_seen = CURRENT_TIMESTAMP WHERE id = $device_id");

// ==========================================
// ⭐️ บันทึกประวัติ และ แจ้งเตือน Alert
// ==========================================
if (isset($registers[0])) {
    $val = $registers[0];

    // 1. บันทึกข้อมูลสำหรับกราฟ (Save every 1 Minute per device)
    $check_last = $conn->query("SELECT UNIX_TIMESTAMP(created_at) as ts FROM device_data_history WHERE device_id = $device_id ORDER BY id DESC LIMIT 1")->fetch_assoc();
    
    // ถ้ายังไม่มีข้อมูลเลย หรือ ผ่านมาแล้วเกิน 60 วินาที ค่อยบันทึกใหม่ (กัน Database ระเบิด)
    if (!$check_last || (time() - $check_last['ts'] >= 60)) {
        @$conn->query("INSERT INTO device_data_history (device_id, value) VALUES ($device_id, $val)");
    }

    // 2. ระบบแจ้งเตือน Min/Max
    $alert_min = floatval($device['alert_min'] ?? 0);
    $alert_max = floatval($device['alert_max'] ?? 0);
    
    $is_alert = false;
    $alert_type = "";
    
    if ($alert_min > 0 && $val < $alert_min) { $is_alert = true; $alert_type = "⚠️ ต่ำกว่าเกณฑ์ (Under Min)"; }
    if ($alert_max > 0 && $val > $alert_max) { $is_alert = true; $alert_type = "🔥 สูงกว่าเกณฑ์ (Over Max)"; }
    
    if ($is_alert) {
        $log_msg = "ค่าที่อ่านได้ ($val) $alert_type";
        @$conn->query("INSERT INTO system_logs (log_type, device_id, message) VALUES ('WARNING', $device_id, '$log_msg')");

        $token = $user['telegram_token'] ?? '';
        $chat_id = $user['telegram_chat_id'] ?? '';
        
        if (!empty($token) && !empty($chat_id)) {
            $last_alert = isset($_SESSION['last_alert'][$device_id]) ? $_SESSION['last_alert'][$device_id] : 0;
            if (time() - $last_alert > 60) {
                $msg = "🚨 <b>[BMS Alert] พบค่าผิดปกติ!</b>\n";
                $msg .= "--------------------------------------\n";
                $msg .= "📟 <b>อุปกรณ์:</b> " . htmlspecialchars($device['name'] ?? '') . "\n";
                $msg .= "📍 <b>สถานที่:</b> " . htmlspecialchars($device['location'] ?? 'ไม่ระบุ') . "\n";
                $msg .= "⚡ <b>ค่าที่อ่านได้:</b> " . $val . "\n";
                $msg .= "🎯 <b>สถานะ:</b> " . $alert_type . "\n";
                $msg .= "🕒 <b>เวลา:</b> " . date('Y-m-d H:i:s');
                
                $url = "https://api.telegram.org/bot$token/sendMessage";
                $post_params = ['chat_id' => $chat_id, 'text' => $msg, 'parse_mode' => 'HTML'];
                $options = [ 'http' => [ 'header' => "Content-type: application/x-www-form-urlencoded\r\n", 'method' => 'POST', 'content' => http_build_query($post_params) ] ];
                $context = stream_context_create($options);
                @file_get_contents($url, false, $context);
                
                $_SESSION['last_alert'][$device_id] = time();
            }
        }
    }
}

echo json_encode(["status" => $status, "byte_count" => $byte_count, "mode" => $mode, "registers" => $registers]);
?>