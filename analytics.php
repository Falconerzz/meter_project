<?php
session_start();
if(!isset($_SESSION['user_id'])){ header("Location: index.php"); exit; }
require 'db.php';

// ดึงรายการอุปกรณ์ทั้งหมดมาใส่ Dropdown ให้ผู้ใช้เลือก
$devices = $conn->query("SELECT id, name, location FROM devices ORDER BY name ASC");
$first_device_id = 0;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Data Analytics | BMS Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style> 
        body { font-family: 'Kanit', sans-serif; background-color: #f8fafc; color: #1e293b; }
        .stat-card { border-radius: 1rem; border: none; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .chart-container { position: relative; height: 60vh; width: 100%; }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div class="main-content p-4">
    <div class="container-fluid">
        
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
            <div>
                <h3 class="fw-bold mb-1"><i data-lucide="bar-chart-2" class="w-6 h-6 inline-block me-2 text-primary"></i> กราฟวิเคราะห์ข้อมูลย้อนหลัง</h3>
                <p class="text-muted small mb-0">แสดงการเปลี่ยนแปลงของค่าที่อ่านได้จากอุปกรณ์ตามช่วงเวลา (Historical Data)</p>
            </div>
            
            <div class="d-flex gap-2 bg-white p-2 rounded-3 shadow-sm border border-slate-200">
                <select id="deviceSelect" class="form-select border-0 fw-bold text-primary" onchange="loadGraph()">
                    <?php while($d = $devices->fetch_assoc()): 
                        if($first_device_id == 0) $first_device_id = $d['id'];
                    ?>
                        <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?> (<?= htmlspecialchars($d['location'] ?? 'ไม่ระบุ') ?>)</option>
                    <?php endwhile; ?>
                </select>
                <div class="vr mx-1"></div>
                <select id="rangeSelect" class="form-select border-0" onchange="loadGraph()">
                    <option value="1H">1 ชั่วโมงที่ผ่านมา</option>
                    <option value="24H">24 ชั่วโมงที่ผ่านมา</option>
                    <option value="7D">7 วันล่าสุด</option>
                </select>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card stat-card bg-white">
                    <div class="card-body p-4 d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small fw-bold mb-1">ค่าสูงสุด (MAX)</p>
                            <h3 class="fw-bold text-danger mb-0" id="statMax">0.00</h3>
                        </div>
                        <div class="bg-danger bg-opacity-10 p-3 rounded-circle text-danger"><i data-lucide="trending-up"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card bg-white">
                    <div class="card-body p-4 d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small fw-bold mb-1">ค่าต่ำสุด (MIN)</p>
                            <h3 class="fw-bold text-info mb-0" id="statMin">0.00</h3>
                        </div>
                        <div class="bg-info bg-opacity-10 p-3 rounded-circle text-info"><i data-lucide="trending-down"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card bg-white">
                    <div class="card-body p-4 d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small fw-bold mb-1">ค่าเฉลี่ย (AVG)</p>
                            <h3 class="fw-bold text-success mb-0" id="statAvg">0.00</h3>
                        </div>
                        <div class="bg-success bg-opacity-10 p-3 rounded-circle text-success"><i data-lucide="activity"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card bg-white">
                    <div class="card-body p-4 d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small fw-bold mb-1">จำนวนข้อมูลที่บันทึก</p>
                            <h3 class="fw-bold text-slate-700 mb-0" id="statCount">0</h3>
                        </div>
                        <div class="bg-slate-100 p-3 rounded-circle text-slate-500"><i data-lucide="database"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4">
                <div class="chart-container">
                    <canvas id="mainChart"></canvas>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
    lucide.createIcons();
    let myChart = null;

    async function loadGraph() {
        const deviceId = document.getElementById('deviceSelect').value;
        const range = document.getElementById('rangeSelect').value;
        
        if(!deviceId) return;

        try {
            // ดึงข้อมูลผ่าน API
            const res = await fetch(`api/get_graph_data.php?device_id=${deviceId}&range=${range}`);
            const data = await res.json();

            // อัปเดตตัวเลขบนการ์ดสถิติ
            document.getElementById('statMax').innerText = data.stats.max;
            document.getElementById('statMin').innerText = data.stats.min;
            document.getElementById('statAvg').innerText = data.stats.avg;
            document.getElementById('statCount').innerText = data.stats.count + " จุด";

            // เตรียมพื้นที่วาดกราฟ
            const ctx = document.getElementById('mainChart').getContext('2d');
            
            // สร้าง Gradient ให้พื้นใต้เส้นกราฟมีสีไล่ระดับ
            let gradient = ctx.createLinearGradient(0, 0, 0, 400);
            gradient.addColorStop(0, 'rgba(59, 130, 246, 0.5)'); // น้ำเงินเข้ม (Top)
            gradient.addColorStop(1, 'rgba(59, 130, 246, 0.0)'); // โปร่งใส (Bottom)

            // ลบกราฟเก่าทิ้งก่อนวาดใหม่
            if (myChart) { myChart.destroy(); }

            // วาดกราฟเส้น (Line Chart)
            myChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.labels,
                    datasets: [{
                        label: 'ค่าที่อ่านได้',
                        data: data.data,
                        borderColor: '#3b82f6',
                        backgroundColor: gradient,
                        borderWidth: 3,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#3b82f6',
                        pointBorderWidth: 2,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        fill: true,
                        tension: 0.4 // ทำให้เส้นกราฟโค้งมนสมูท (UX)
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { 
                            mode: 'index', 
                            intersect: false, 
                            backgroundColor: '#0f172a', 
                            titleFont: { family: 'Kanit' }, 
                            bodyFont: { family: 'Kanit' } 
                        }
                    },
                    scales: {
                        y: { grid: { borderDash: [5, 5], color: '#e2e8f0' }, beginAtZero: false },
                        x: { grid: { display: false } }
                    },
                    interaction: { mode: 'nearest', axis: 'x', intersect: false }
                }
            });
        } catch (err) {
            console.error("Error loading graph:", err);
        }
    }

    // โหลดกราฟทันทีเมื่อหน้าเว็บพร้อม
    document.addEventListener('DOMContentLoaded', loadGraph);
</script>
</body>
</html>