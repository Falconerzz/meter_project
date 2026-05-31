<?php
session_start();
require '../db.php';
header('Content-Type: application/json');

$device_id = isset($_GET['device_id']) ? intval($_GET['device_id']) : 0;
$range = isset($_GET['range']) ? $_GET['range'] : '1H';

if ($device_id === 0) { 
    echo json_encode(['error' => 'No device ID provided']); 
    exit; 
}

$time_filter = "";
if ($range == '1H') { 
    $time_filter = "AND created_at >= NOW() - INTERVAL 1 HOUR"; 
} else if ($range == '24H') { 
    $time_filter = "AND created_at >= NOW() - INTERVAL 24 HOUR"; 
} else if ($range == '7D') { 
    $time_filter = "AND created_at >= NOW() - INTERVAL 7 DAY"; 
}

$sql = "SELECT value, DATE_FORMAT(created_at, '%H:%i') as time_lbl, DATE_FORMAT(created_at, '%d/%m') as date_lbl 
        FROM device_data_history 
        WHERE device_id = $device_id $time_filter 
        ORDER BY created_at ASC";

$result = $conn->query($sql);

$labels = [];
$data = [];
$max = 0;
$min = 999999;
$sum = 0;
$count = 0;

if($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $labels[] = ($range == '7D') ? $row['date_lbl'].' '.$row['time_lbl'] : $row['time_lbl'];
        $data[] = floatval($row['value']);
        
        if(floatval($row['value']) > $max) $max = floatval($row['value']);
        if(floatval($row['value']) < $min) $min = floatval($row['value']);
        $sum += floatval($row['value']);
        $count++;
    }
} else {
    $min = 0;
}

$avg = ($count > 0) ? round($sum / $count, 2) : 0;

echo json_encode([
    'labels' => $labels,
    'data' => $data,
    'stats' => [
        'max' => $max, 
        'min' => $min, 
        'avg' => $avg, 
        'count' => $count
    ]
]);
?>