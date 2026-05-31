<?php
session_start();
if(!isset($_SESSION['user_id'])){ 
    header("Location: index.php"); 
    exit; 
}
require 'db.php';

// รับค่าตัวกรอง (ถ้ามี)
$type_filter = isset($_GET['type']) ? $conn->real_escape_string($_GET['type']) : 'ALL';
$where_clause = "";
if($type_filter !== 'ALL') {
    $where_clause = "WHERE l.log_type = '$type_filter'";
}

$sql = "SELECT l.id, l.log_type, d.name as device_name, d.location, l.message, l.created_at 
        FROM system_logs l 
        LEFT JOIN devices d ON l.device_id = d.id 
        $where_clause 
        ORDER BY l.id DESC";
$result = $conn->query($sql);

// ตั้งค่า Header สำหรับดาวน์โหลดไฟล์ CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=BMS_System_Logs_' . date('Ymd_His') . '.csv');

// ป้องกันปัญหาภาษาไทยเพี้ยนใน Excel ด้วยการส่งค่า BOM (Byte Order Mark)
echo "\xEF\xBB\xBF";

$output = fopen('php://output', 'w');

// เขียนหัวตาราง (Header Row)
fputcsv($output, array('ID', 'ประเภท (Type)', 'วัน-เวลา (Date/Time)', 'อุปกรณ์ (Device)', 'สถานที่ (Location)', 'รายละเอียด (Message)'));

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, array(
            $row['id'],
            $row['log_type'],
            $row['created_at'],
            $row['device_name'] ? $row['device_name'] : 'System',
            $row['location'] ? $row['location'] : '-',
            $row['message']
        ));
    }
}
fclose($output);
exit;
?>