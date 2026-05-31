<?php
session_start();
if(!isset($_SESSION['user_id'])){ 
    header("Location: index.php"); 
    exit; 
}
require 'db.php';

// จัดการตัวกรอง
$type_filter = isset($_GET['type']) ? $conn->real_escape_string($_GET['type']) : 'ALL';
$where_clause = "";
if($type_filter !== 'ALL') {
    $where_clause = "WHERE l.log_type = '$type_filter'";
}

// ดึงข้อมูล Log จำกัดแค่ 500 รายการล่าสุดเพื่อไม่ให้หน้าเว็บอืด
$sql = "SELECT l.*, d.name as device_name, d.location 
        FROM system_logs l 
        LEFT JOIN devices d ON l.device_id = d.id 
        $where_clause 
        ORDER BY l.id DESC LIMIT 500";
$logs = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>System Logs | BMS Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style> 
        body { font-family: 'Kanit', sans-serif; background-color: #f8fafc; color: #1e293b; } 
        .table-custom { background: #fff; border-radius: 1rem; overflow: hidden; }
        .table-custom th { background-color: #f1f5f9; color: #475569; font-weight: 600; text-transform: uppercase; font-size: 0.85rem; letter-spacing: 0.5px; border-bottom: 2px solid #e2e8f0; }
        .table-custom td { vertical-align: middle; color: #334155; border-bottom: 1px solid #f1f5f9; padding: 1rem; }
        .table-custom tbody tr:hover { background-color: #f8fafc; }
        
        .badge-info { background-color: #eff6ff; color: #3b82f6; border: 1px solid #bfdbfe; }
        .badge-warning { background-color: #fefce8; color: #ca8a04; border: 1px solid #fef08a; }
        .badge-error { background-color: #fef2f2; color: #ef4444; border: 1px solid #fecaca; }
        
        .filter-select { min-width: 150px; border-radius: 0.5rem; }
        .btn-excel { background-color: #10b981; color: white; border-radius: 0.5rem; transition: all 0.2s; }
        .btn-excel:hover { background-color: #059669; color: white; transform: translateY(-2px); box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.3); }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div class="main-content p-4">
    <div class="container-fluid">
        
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
            <div>
                <h3 class="fw-bold mb-1"><i data-lucide="clipboard-list" class="w-6 h-6 inline-block me-2 text-primary"></i> ประวัติระบบ (System Logs)</h3>
                <p class="text-muted small mb-0">บันทึกเหตุการณ์ สถานะอุปกรณ์ และการแจ้งเตือนความผิดปกติต่างๆ</p>
            </div>
            
            <div class="d-flex gap-2">
                <form method="GET" class="d-flex gap-2">
                    <select name="type" class="form-select border-slate-200 filter-select" onchange="this.form.submit()">
                        <option value="ALL" <?= $type_filter == 'ALL' ? 'selected' : '' ?>>ทุกประเภท</option>
                        <option value="INFO" <?= $type_filter == 'INFO' ? 'selected' : '' ?>>🟢 ข้อมูล (Info)</option>
                        <option value="WARNING" <?= $type_filter == 'WARNING' ? 'selected' : '' ?>>⚠️ เตือน (Warning)</option>
                        <option value="ERROR" <?= $type_filter == 'ERROR' ? 'selected' : '' ?>>🔴 แจ้งเหตุ (Error)</option>
                    </select>
                </form>
                <a href="export_logs.php?type=<?= $type_filter ?>" class="btn btn-excel px-4 shadow-sm d-flex align-items-center fw-medium">
                    <i data-lucide="download" class="w-4 h-4 me-2"></i> Export Excel
                </a>
            </div>
        </div>

        <div class="card border-0 rounded-4 shadow-sm table-custom">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th class="px-4 py-3" style="width: 180px;">วัน-เวลา</th>
                                <th class="py-3" style="width: 120px;">ประเภท</th>
                                <th class="py-3" style="width: 250px;">อุปกรณ์ / แหล่งที่มา</th>
                                <th class="py-3">รายละเอียดข้อความ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($logs->num_rows > 0): ?>
                                <?php while($row = $logs->fetch_assoc()): 
                                    // กำหนดสีตามประเภท Log
                                    $badge_class = 'badge-info';
                                    $icon = 'info';
                                    if ($row['log_type'] == 'WARNING') { $badge_class = 'badge-warning'; $icon = 'alert-triangle'; }
                                    if ($row['log_type'] == 'ERROR') { $badge_class = 'badge-error'; $icon = 'x-circle'; }
                                ?>
                                <tr>
                                    <td class="px-4 text-muted small font-monospace"><?= date('d/m/Y H:i:s', strtotime($row['created_at'])) ?></td>
                                    <td>
                                        <span class="badge <?= $badge_class ?> px-3 py-2 rounded-pill w-100 text-start d-flex align-items-center">
                                            <i data-lucide="<?= $icon ?>" class="w-3 h-3 me-1"></i> <?= $row['log_type'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if($row['device_name']): ?>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($row['device_name']) ?></div>
                                            <div class="text-muted small"><i data-lucide="map-pin" class="w-3 h-3 inline-block"></i> <?= htmlspecialchars($row['location']) ?></div>
                                        <?php else: ?>
                                            <span class="text-muted fw-bold">System</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-medium text-slate-700"><?= htmlspecialchars($row['message']) ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted">
                                        <i data-lucide="clipboard-x" class="w-12 h-12 mb-3 text-slate-300 mx-auto"></i>
                                        <p class="mb-0 fw-bold fs-5">ไม่มีข้อมูล Log</p>
                                        <p class="small">ยังไม่มีการบันทึกเหตุการณ์ในระบบ</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white border-top p-3 text-end text-muted small">
                แสดงผลสูงสุด 500 รายการล่าสุด (เรียงจากใหม่ไปเก่า)
            </div>
        </div>

    </div>
</div>

<script>
    lucide.createIcons();
</script>
</body>
</html>