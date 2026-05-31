<?php
session_start();
if(!isset($_SESSION['user_id']) || !isset($_GET['id'])){ 
    header("Location: devices.php"); 
    exit; 
}
require 'db.php';

function timeAgoThai($datetime) {
    if (empty($datetime)) return "ไม่ระบุ";
    $time_ago = strtotime($datetime);
    $current_time = time();
    $time_difference = $current_time - $time_ago;
    $seconds = $time_difference;
    $minutes = round($seconds / 60);
    $hours = round($seconds / 3600);
    $days = round($seconds / 86400);
    
    if($seconds <= 60) return "เพิ่งเพิ่มเมื่อสักครู่";
    else if($minutes <= 60) return "$minutes นาทีที่แล้ว";
    else if($hours <= 24) return "$hours ชั่วโมงที่แล้ว";
    else return "$days วันที่แล้ว";
}

$id = intval($_GET['id']);
$device = $conn->query("SELECT * FROM devices WHERE id = $id")->fetch_assoc();

if(!$device) { 
    echo "<script>alert('ไม่พบอุปกรณ์ในระบบ'); window.location.href='devices.php';</script>"; 
    exit; 
}

// ⭐️ ตัวแปรเช็คว่าเปิดจาก Modal (Iframe) ในหน้าแผนที่หรือไม่
$is_modal = isset($_GET['modal']) && $_GET['modal'] == '1';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($device['name']) ?> | Real-time Modbus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;600&family=JetBrains+Mono&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style> 
        /* ถ้าเปิดแบบป๊อปอัป ให้พื้นหลังเป็นสีน้ำเงินเข้ม Dark Mode */
        body { font-family: 'Kanit', sans-serif; background-color: <?= $is_modal ? '#0f172a' : '#f3f4f6' ?>; color: <?= $is_modal ? '#f8fafc' : '#1e293b' ?>; overflow-x: hidden; } 
        
        .console { font-family: 'JetBrains Mono', monospace; background: #111827; color: #10b981; padding: 15px; border-radius: 8px; min-height: 300px; font-size: 0.9rem;} 
        .status-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 5px; }
        .dot-active { background-color: #10b981; box-shadow: 0 0 8px #10b981; animation: pulse 1.5s infinite; }
        .dot-inactive { background-color: #ef4444; }
        @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.4; } 100% { opacity: 1; } }

        /* CSS สำหรับ Dark Mode ใน Modal */
        <?php if($is_modal): ?>
            .card { background-color: #1e293b !important; border-color: #334155 !important; }
            .list-group-item { background-color: #1e293b !important; color: #f8fafc !important; border-color: #334155 !important; }
            .text-muted { color: #94a3b8 !important; }
            .bg-light { background-color: #334155 !important; color: #f8fafc !important; }
            .form-control, .form-select { background-color: #334155 !important; border-color: #475569 !important; color: #f8fafc !important; }
        <?php endif; ?>
    </style>
</head>
<body>

<?php if(!$is_modal): // โชว์ Sidebar เฉพาะตอนเปิดหน้าปกติ ?>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content p-4">
<?php else: // เปิดผ่านป๊อปอัป ให้เอาขอบออก ?>
    <div class="p-3">
<?php endif; ?>

    <div class="container-fluid">
        
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <?php if(!$is_modal): // ซ่อนปุ่มย้อนกลับตอนอยู่ใน Modal ?>
                <a href="devices.php" class="btn btn-outline-secondary btn-sm rounded-circle p-2 shadow-sm">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                </a>
                <?php endif; ?>
                <div>
                    <h3 class="fw-bold mb-0 <?= $is_modal ? 'text-white' : '' ?>">📡 ดูรายละเอียดและมอนิเตอร์</h3>
                    <p class="<?= $is_modal ? 'text-white-50' : 'text-muted' ?> small mb-0">แสดงผลข้อมูลแบบ Real-time จาก Modbus TCP</p>
                </div>
            </div>
            
            <div class="d-flex align-items-center gap-3 <?= $is_modal ? 'bg-dark border-secondary' : 'bg-white border' ?> p-2 px-3 rounded-pill shadow-sm">
                <?php if($_SESSION['role'] !== 'Viewer'): ?>
                <div class="form-check form-switch fs-5 mb-0">
                    <input class="form-check-input border-primary cursor-pointer" type="checkbox" role="switch" id="toggleActive" 
                        <?= $device['is_active'] ? 'checked' : '' ?> 
                        onchange="toggleDeviceActive(<?= $device['id'] ?>, this.checked)">
                    <label class="form-check-label fs-6 fw-bold <?= $is_modal ? 'text-white' : 'text-slate-600' ?> mt-1 cursor-pointer" for="toggleActive">อนุญาตรับค่า (Active)</label>
                </div>
                <?php endif; ?>

                <?php if($_SESSION['role'] === 'Admin' && !$is_modal): // ซ่อนปุ่มลบตอนอยู่ใน Modal ?>
                <div class="vr"></div>
                <button onclick="deleteDevice(<?= $device['id'] ?>, '<?= htmlspecialchars($device['name']) ?>')" class="btn btn-sm btn-danger rounded-pill px-3">
                    <i data-lucide="trash-2" class="w-4 h-4 inline-block me-1"></i> ลบอุปกรณ์นี้
                </button>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card shadow-sm border-0 rounded-4 mb-4">
                    <?php $img_src = filter_var($device['image'], FILTER_VALIDATE_URL) ? $device['image'] : "assets/uploads/" . $device['image']; ?>
                    <img src="<?= $img_src ?>" class="card-img-top p-4 <?= $is_modal ? 'bg-dark' : 'bg-light' ?> rounded-top-4" style="height: 250px; object-fit: contain;" onerror="this.src='https://via.placeholder.com/200'">
                    <div class="card-body border-top <?= $is_modal ? 'border-secondary' : '' ?>">
                        <h5 class="fw-bold text-center mb-4 text-primary"><?= htmlspecialchars($device['name']) ?></h5>
                        <ul class="list-group list-group-flush small">
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span class="text-muted"><i data-lucide="database" class="w-4 h-4 inline-block me-1"></i> Data Mode</span> 
                                <strong class="fs-6">
                                    <?= (!empty($device['mode']) && strtolower($device['mode']) == 'mock') ? '<span class="text-warning">🟠 จำลองข้อมูล (Mock)</span>' : '<span class="text-success">🟢 รับค่าจากเครื่องจริง</span>' ?>
                                </strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span class="text-muted"><i data-lucide="map-pin" class="w-4 h-4 inline-block me-1"></i> Location</span> 
                                <strong class="fs-6"><?= htmlspecialchars($device['location'] ?? 'ไม่ระบุ') ?></strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span class="text-muted"><i data-lucide="network" class="w-4 h-4 inline-block me-1"></i> IP : Port</span> 
                                <strong class="fs-6 font-monospace"><?= htmlspecialchars($device['ip_address']) ?> : <?= htmlspecialchars($device['port']) ?></strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 border-bottom-0">
                                <span class="text-muted"><i data-lucide="cpu" class="w-4 h-4 inline-block me-1"></i> Slave ID</span> 
                                <strong class="fs-6"><?= htmlspecialchars($device['slave_id']) ?></strong>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 <?= $is_modal ? 'bg-dark' : 'bg-light' ?> rounded-3 mt-2 p-2 border-bottom-0">
                                <span class="text-muted"><i data-lucide="calendar-clock" class="w-4 h-4 inline-block me-1"></i> วันที่เพิ่มเข้าระบบ</span> 
                                <div class="text-end">
                                    <strong class="fs-6 d-block"><?= date('d/m/Y H:i', strtotime($device['created_at'])) ?> น.</strong>
                                    <span class="small text-primary fw-medium"><?= timeAgoThai($device['created_at']) ?></span>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card shadow-sm border-0 rounded-4 h-100">
                    <div class="card-header bg-dark text-white p-3 rounded-top-4 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2">
                            <i data-lucide="terminal" class="w-5 h-5 text-success"></i><h6 class="mb-0 fw-bold">Live Modbus Data</h6>
                        </div>
                        <div class="text-end small">
                            <span id="pollIndicator" class="status-dot dot-inactive"></span> 
                            <span id="pollStatusText" class="text-white-50 fw-medium">Stopped</span>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <form id="modbusForm" class="row g-3 mb-4">
                            <input type="hidden" id="ip" value="<?= htmlspecialchars($device['ip_address']) ?>">
                            <input type="hidden" id="port" value="<?= htmlspecialchars($device['port']) ?>">
                            <input type="hidden" id="slave" value="<?= htmlspecialchars($device['slave_id']) ?>">
                            
                            <div class="col-md-4">
                                <label class="form-label fw-bold text-muted small">Function Code</label>
                                <select id="fc" class="form-select bg-light" onchange="restartPolling()">
                                    <option value="3">03 Read Holding Registers</option>
                                    <option value="4">04 Read Input Registers</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold text-muted small">Start Address (Dec)</label>
                                <input type="number" id="address" class="form-control bg-light" value="0" min="0" onchange="restartPolling()">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold text-muted small">Quantity</label>
                                <input type="number" id="quantity" class="form-control bg-light" value="10" min="1" max="100" onchange="restartPolling()">
                            </div>
                            <div class="col-12 mt-4 text-end">
                                <button type="button" class="btn btn-danger px-4 shadow-sm fw-bold" id="btnTogglePoll" onclick="togglePolling()">
                                    <i data-lucide="square" class="w-4 h-4 inline-block me-1"></i> หยุดอ่านค่า (Stop)
                                </button>
                            </div>
                        </form>
                        
                        <div class="d-flex justify-content-between align-items-end mb-2">
                            <h6 class="fw-bold text-muted small text-uppercase tracking-wider mb-0">Response Data:</h6>
                            <small id="lastUpdate" class="text-muted">Last Update: --:--:--</small>
                        </div>
                        
                        <div class="console shadow-inner">
                            <div id="statusConsole" class="mb-2 text-white-50">Initialize Auto-Read...</div>
                            <div id="dataConsole"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    lucide.createIcons();

    let pollInterval; 
    let isPolling = false; 
    const pollRate = 3000;

    // 🎚️ ฟังก์ชันสวิตช์เปิด/ปิด
    function toggleDeviceActive(id, isChecked) {
        let isActive = isChecked ? 1 : 0;
        
        fetch('api/toggle_device.php', { 
            method: 'POST', 
            headers: { 'Content-Type': 'application/json' }, 
            body: JSON.stringify({ id: id, is_active: isActive }) 
        })
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {
                if(!isChecked) {
                    Swal.fire({title: 'ระงับการรับค่า', text: 'ระบบจะไม่ดึงข้อมูลจากอุปกรณ์นี้ชั่วคราว', icon: 'info', timer: 1500, showConfirmButton: false});
                    if(isPolling) togglePolling(); 
                    document.getElementById('statusConsole').innerHTML = "> <span class='text-danger fw-bold'>[SYSTEM] อุปกรณ์ถูกตั้งค่าให้งดรับข้อมูลชั่วคราว</span>";
                    document.getElementById('dataConsole').innerHTML = '';
                } else {
                    Swal.fire({title: 'เปิดรับค่า', text: 'สามารถดึงข้อมูลได้ตามปกติแล้ว', icon: 'success', timer: 1500, showConfirmButton: false});
                    if(!isPolling) togglePolling();
                }
            } else {
                Swal.fire('ข้อผิดพลาด', data.message, 'error');
                document.getElementById('toggleActive').checked = !isChecked;
            }
        });
    }

    // 📡 ฟังก์ชันดึงค่า Modbus API
    async function readModbusData() {
        const toggleEle = document.getElementById('toggleActive');
        if(toggleEle && !toggleEle.checked) {
            document.getElementById('statusConsole').innerHTML = "> <span class='text-danger fw-bold'>[SYSTEM] กรุณาเปิดสวิตช์ 'อนุญาตรับค่า' ก่อน</span>";
            if(isPolling) togglePolling();
            return;
        }

        const statusConsole = document.getElementById('statusConsole');
        const dataConsole = document.getElementById('dataConsole');
        const lastUpdate = document.getElementById('lastUpdate');
        
        const payload = {
            device_id: <?= $device['id'] ?>, 
            ip: document.getElementById('ip').value, 
            port: document.getElementById('port').value, 
            slave: document.getElementById('slave').value, 
            fc: document.getElementById('fc').value, 
            address: document.getElementById('address').value, 
            quantity: document.getElementById('quantity').value
        };

        try {
            const res = await fetch('api/modbus_read.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
            const data = await res.json();
            const now = new Date().toLocaleTimeString('th-TH');
            lastUpdate.innerText = `Last Update: ${now}`;

            if(data.status === 'success') {
                statusConsole.innerHTML = `> Status: <span style="color:#10b981">OK (200)</span> | Mode: <span class="text-info text-uppercase">${data.mode}</span> | Bytes: ${data.byte_count}`;
                
                let output = `<table class="table table-sm table-dark mt-2 mb-0" style="color:#10b981; border-color:#374151; background: transparent;">`;
                output += `<thead><tr><th style="color:#9ca3af">Address</th><th style="color:#9ca3af">Value (Dec)</th><th style="color:#9ca3af">Value (Hex)</th></tr></thead><tbody>`;
                
                let startAddr = parseInt(payload.address);
                data.registers.forEach((val, index) => {
                    let hex = "0x" + val.toString(16).padStart(4, '0').toUpperCase();
                    let valStyle = (val < 210 || val > 240) ? "color:#ef4444;" : "";
                    output += `<tr><td>${startAddr + index}</td><td class="fw-bold" style="${valStyle}">${val}</td><td>${hex}</td></tr>`;
                });
                output += `</tbody></table>`;
                dataConsole.innerHTML = output;
            } else {
                statusConsole.innerHTML = `> 🚨 <span style="color:#ef4444; font-weight:bold;">${data.message}</span>`;
                dataConsole.innerHTML = '';
            }
        } catch (err) { 
            statusConsole.innerHTML = `> 🚨 <span class="text-danger">System Error: ไม่สามารถเชื่อมต่อกับ API Server หรือโครงสร้างข้อมูลผิดพลาด</span>`; 
            dataConsole.innerHTML = '';
        }
    }

    function togglePolling() {
        const toggleEle = document.getElementById('toggleActive');
        if (toggleEle && !isPolling && !toggleEle.checked) { 
            Swal.fire('ระงับการรับค่า', 'กรุณาเปิดสวิตช์ "อนุญาตรับค่า" ก่อนเริ่มดึงข้อมูล', 'warning'); 
            return; 
        }

        const btn = document.getElementById('btnTogglePoll');
        const indicator = document.getElementById('pollIndicator');
        const statusText = document.getElementById('pollStatusText');

        if (isPolling) {
            clearInterval(pollInterval); 
            isPolling = false;
            btn.classList.replace('btn-danger', 'btn-success'); 
            btn.innerHTML = '<i data-lucide="play" class="w-4 h-4 inline-block me-1"></i> เริ่มอ่านค่า (Auto-Read)';
            indicator.classList.replace('dot-active', 'dot-inactive'); 
            statusText.innerText = "Stopped";
            statusText.classList.remove('text-success');
            statusText.classList.add('text-white-50');
        } else {
            readModbusData(); 
            pollInterval = setInterval(readModbusData, pollRate); 
            isPolling = true;
            btn.classList.replace('btn-success', 'btn-danger'); 
            btn.innerHTML = '<i data-lucide="square" class="w-4 h-4 inline-block me-1"></i> หยุดอ่านค่า (Stop)';
            indicator.classList.replace('dot-inactive', 'dot-active'); 
            statusText.innerText = "Live Polling...";
            statusText.classList.remove('text-white-50');
            statusText.classList.add('text-success');
        }
        lucide.createIcons();
    }

    function restartPolling() { 
        if(isPolling) { clearInterval(pollInterval); readModbusData(); pollInterval = setInterval(readModbusData, pollRate); } 
    }
    
    // เริ่มอ่านค่าอัตโนมัติเมื่อโหลดหน้าเสร็จ
    document.addEventListener('DOMContentLoaded', () => { 
        const toggleEle = document.getElementById('toggleActive');
        if(!toggleEle || toggleEle.checked) { togglePolling(); } 
        else { document.getElementById('statusConsole').innerHTML = "> <span class='text-danger fw-bold'>[SYSTEM] อุปกรณ์นี้ถูกตั้งค่าให้ระงับการรับข้อมูลชั่วคราว</span>"; }
    });

    <?php if(!$is_modal): // สคริปต์ลบอุปกรณ์ จะมีแค่ในหน้าปกติ ไม่แสดงในป๊อปอัปแผนที่ ?>
    function deleteDevice(id, name) {
        Swal.fire({
            title: 'ยืนยันการลบอุปกรณ์?', html: `คุณกำลังจะลบ <b>${name}</b><br><span style="color:#ef4444; font-size: 0.9em;">*ข้อมูลประวัติจะหายทั้งหมด!</span>`,
            icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', cancelButtonColor: '#94a3b8', confirmButtonText: 'ลบข้อมูล', cancelButtonText: 'ยกเลิก'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('api/delete_device.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: id }) })
                .then(res => res.json()).then(data => { if(data.status === 'success') window.location.href = 'devices.php'; });
            }
        });
    }
    <?php endif; ?>
</script>
</body>
</html>