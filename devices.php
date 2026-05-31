<?php
session_start();
if(!isset($_SESSION['user_id'])){ 
    header("Location: index.php"); 
    exit; 
}
require 'db.php';

// ฟังก์ชันคำนวณเวลา (Time Ago)
function timeAgoThai($datetime) {
    if (empty($datetime)) return "ไม่ระบุ";
    $time_ago = strtotime($datetime);
    $current_time = time();
    $time_difference = $current_time - $time_ago;
    $seconds = $time_difference;
    $minutes = round($seconds / 60);
    $hours = round($seconds / 3600);
    $days = round($seconds / 86400);
    $weeks = round($seconds / 604800);
    $months = round($seconds / 2629440);
    
    if($seconds <= 60) return "เพิ่งเพิ่มเมื่อสักครู่";
    else if($minutes <= 60) return "$minutes นาทีที่แล้ว";
    else if($hours <= 24) return "$hours ชั่วโมงที่แล้ว";
    else if($days <= 7) return "$days วันที่แล้ว";
    else if($weeks <= 4.3) return "$weeks สัปดาห์ที่แล้ว";
    else return "$months เดือนที่แล้ว";
}

// ดึงข้อมูลหมวดหมู่ทั้งหมด
$cats = $conn->query("SELECT * FROM categories");

// ดึงข้อมูลอุปกรณ์ทั้งหมด
$sql = "SELECT d.*, c.name as cat_name, c.color as cat_color 
        FROM devices d 
        LEFT JOIN categories c ON d.category_id = c.id 
        ORDER BY d.id DESC";
$devices = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Device Management | BMS Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style> 
        body { font-family: 'Kanit', sans-serif; background-color: #f8fafc; color: #1e293b; } 
        
        /* ⭐️ สไตล์สำหรับไฮไลท์คำค้นหา (Search Highlight) */
        .highlight {
            background-color: #fef08a; /* สีเหลืองอ่อน */
            color: #854d0e; /* สีน้ำตาลเข้มให้อ่านง่าย */
            font-weight: 700;
            padding: 0.1rem 0.2rem;
            border-radius: 0.25rem;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        /* ปุ่มหมวดหมู่ */
        .filter-btn { border-radius: 50rem; padding: 0.4rem 1.2rem; font-weight: 600; font-size: 0.9rem; border: 2px solid var(--cat-color); background-color: transparent; color: var(--cat-color); transition: all 0.3s; }
        .filter-btn:hover { background-color: var(--cat-color); color: white; opacity: 0.8; transform: translateY(-2px); }
        .filter-btn.active { background-color: var(--cat-color); color: white; box-shadow: 0 4px 10px rgba(0,0,0,0.15); transform: translateY(0); }

        /* การ์ดอุปกรณ์ */
        .bms-card { background: #ffffff; border-radius: 1.25rem; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); overflow: hidden; }
        .bms-card:hover { transform: translateY(-6px); box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04); border-color: #cbd5e1; }
        
        .img-wrapper { background: radial-gradient(circle at center, #ffffff 0%, #f1f5f9 100%); position: relative; padding: 2rem; text-align: center; border-bottom: 1px solid #f1f5f9; }
        .device-img { height: 120px; object-fit: contain; filter: drop-shadow(0 10px 15px rgba(0,0,0,0.1)); transition: transform 0.4s ease; }
        .bms-card:hover .device-img { transform: scale(1.08); }

        /* ป้ายสถานะ */
        .status-badge { position: absolute; top: 1rem; right: 1rem; padding: 0.4rem 1rem; border-radius: 2rem; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.5px; background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(8px); box-shadow: 0 4px 10px rgba(0,0,0,0.08); display: flex; align-items: center; gap: 0.5rem; text-transform: uppercase; transition: all 0.3s; border: 1px solid rgba(255,255,255,0.5); }
        .status-dot { width: 8px; height: 8px; border-radius: 50%; transition: background-color 0.3s; }
        
        .status-badge.online { color: #059669; border-color: #a7f3d0; } .status-badge.online .status-dot { background-color: #10b981; box-shadow: 0 0 8px #10b981; }
        .status-badge.offline { color: #dc2626; border-color: #fecaca; } .status-badge.offline .status-dot { background-color: #ef4444; box-shadow: 0 0 8px #ef4444; }
        .status-badge.checking { color: #d97706; border-color: #fde68a; } .status-badge.checking .status-dot { background-color: #f59e0b; animation: pulse 1s infinite; }
        
        @keyframes pulse { 0% { opacity: 1; transform: scale(1); } 50% { opacity: 0.5; transform: scale(1.2); } 100% { opacity: 1; transform: scale(1); } }

        /* ปุ่ม Action */
        .btn-action { border: none; font-weight: 600; transition: all 0.2s; display: flex; align-items: center; justify-content: center; gap: 0.4rem; padding: 0.6rem 1rem; }
        .btn-monitor { background-color: #eff6ff; color: #2563eb; } .btn-monitor:hover { background-color: #3b82f6; color: white; transform: translateY(-2px); }
        .btn-edit { background-color: #fefce8; color: #ca8a04; } .btn-edit:hover { background-color: #eab308; color: white; transform: translateY(-2px); }
        .btn-delete { background-color: #fef2f2; color: #ef4444; } .btn-delete:hover { background-color: #ef4444; color: white; transform: translateY(-2px); }
        
        .cat-badge { padding: 0.35rem 1rem; border-radius: 50rem; font-size: 0.75rem; font-weight: 700; display: inline-block; align-self: flex-start; text-transform: uppercase; letter-spacing: 0.5px; }

        /* ช่องค้นหา UX/UI */
        .search-box:focus-within { box-shadow: 0 0 0 0.25rem rgba(59, 130, 246, 0.25); border-color: #3b82f6 !important; }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div class="main-content p-4">
    <div class="container-fluid">
        
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
            <div>
                <h3 class="fw-bold mb-1" style="color: #0f172a;">📋 Device Management</h3>
                <p class="text-muted small mb-0">
                    สถานะการเชื่อมต่อถูกอัปเดตอัตโนมัติ 
                    <span id="syncText" class="text-warning fw-bold ms-2 bg-warning bg-opacity-10 px-2 py-1 rounded-pill">
                        <i class="spinner-border spinner-border-sm me-1"></i>กำลังเช็คสถานะเครือข่าย...
                    </span>
                </p>
            </div>
            <?php if($_SESSION['role'] === 'Admin' || $_SESSION['role'] === 'Operator'): ?>
            <a href="device_add.php" class="btn btn-primary rounded-pill px-4 py-2 shadow-sm d-flex align-items-center gap-2 fw-semibold" style="transition: all 0.3s; hover:transform:translateY(-2px);">
                <i data-lucide="plus" class="w-4 h-4"></i> เพิ่มอุปกรณ์ใหม่
            </a>
            <?php endif; ?>
        </div>
        
        <div class="bg-white p-4 rounded-4 shadow-sm mb-4 border border-slate-200 d-flex flex-column gap-3">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-center">
                <div class="d-flex flex-wrap gap-2 align-items-center" id="categoryFilters">
                    <span class="fw-bold me-2 text-slate-400 small text-uppercase tracking-wider"><i data-lucide="tag" class="w-4 h-4 inline-block me-1"></i> หมวดหมู่ :</span>
                    <button class="filter-btn active" data-filter="all" style="--cat-color: #64748b;">ทั้งหมด</button>
                    <?php while($c = $cats->fetch_assoc()): ?>
                        <button class="filter-btn" data-filter="<?= $c['id'] ?>" style="--cat-color: <?= $c['color'] ?>;"><?= htmlspecialchars($c['name']) ?></button>
                    <?php endwhile; ?>
                </div>

                <div class="d-flex gap-3">
                    <select id="statusFilter" class="form-select form-select-sm fw-medium border-slate-200 text-slate-600 rounded-3 shadow-sm" style="width: 140px; height: 38px;" onchange="applyFilters()">
                        <option value="all">สถานะทั้งหมด</option>
                        <option value="Online">🟢 Online</option>
                        <option value="Offline">🔴 Offline</option>
                    </select>
                    <select id="sortFilter" class="form-select form-select-sm fw-medium border-slate-200 text-slate-600 rounded-3 shadow-sm" style="width: 160px; height: 38px;" onchange="applyFilters()">
                        <option value="default">ค่าเริ่มต้น (Online ขึ้นก่อน)</option>
                        <option value="newest">เพิ่มใหม่สุด</option>
                        <option value="oldest">เก่าสุด</option>
                    </select>
                </div>
            </div>
            
            <div class="d-flex gap-2 align-items-center border-top border-slate-100 pt-3 mt-1">
                <span class="fw-bold text-slate-400 small text-uppercase tracking-wider me-2 d-none d-md-inline">
                    <i data-lucide="search" class="w-4 h-4 inline-block me-1"></i> ค้นหา :
                </span>
                <select id="searchField" class="form-select border-slate-200 text-slate-700 fw-medium rounded-3 shadow-sm" style="width: 180px; height: 42px;" onchange="applyFilters()">
                    <option value="all">ค้นหาจากทั้งหมด</option>
                    <option value="name">ชื่ออุปกรณ์</option>
                    <option value="location">สถานที่ติดตั้ง</option>
                    <option value="ip">IP Address</option>
                    <option value="slave">Slave ID</option>
                </select>
                <div class="input-group search-box flex-grow-1 shadow-sm rounded-3 overflow-hidden border border-slate-200 transition-all">
                    <span class="input-group-text bg-white border-0"><i data-lucide="search" class="w-5 h-5 text-primary"></i></span>
                    <input type="text" id="searchInput" class="form-control border-0 fw-medium text-slate-700 placeholder-slate-400" style="height: 42px; box-shadow: none;" placeholder="พิมพ์ข้อความที่ต้องการค้นหา เพื่อไฮไลท์ข้อมูล..." onkeyup="applyFilters()">
                </div>
            </div>
        </div>

        <div class="row g-4" id="deviceGrid">
            <?php 
            $device_ids = []; 
            while($d = $devices->fetch_assoc()): 
                $device_ids[] = $d['id'];
                $catColor = !empty($d['cat_color']) ? $d['cat_color'] : '#64748b';
            ?>
            <div class="col-md-6 col-lg-4 col-xl-3 device-item" 
                 data-cat="<?= $d['category_id'] ?>" 
                 data-status="checking" 
                 data-id="<?= $d['id'] ?>"
                 data-name="<?= htmlspecialchars(strtolower($d['name'])) ?>"
                 data-location="<?= htmlspecialchars(strtolower($d['location'] ?? 'ไม่ระบุ')) ?>"
                 data-ip="<?= htmlspecialchars(strtolower($d['ip_address'].':'.$d['port'])) ?>"
                 data-slave="<?= htmlspecialchars(strtolower($d['slave_id'])) ?>">
                
                <div class="bms-card h-100 d-flex flex-column">
                    <div class="img-wrapper">
                        <div class="status-badge checking" id="badge-<?= $d['id'] ?>">
                            <span class="status-dot"></span><span class="status-text">Checking...</span>
                        </div>
                        <?php $img_src = filter_var($d['image'], FILTER_VALIDATE_URL) ? $d['image'] : "assets/uploads/" . $d['image']; ?>
                        <img src="<?= $img_src ?>" class="device-img" onerror="this.src='https://via.placeholder.com/200?text=No+Image'">
                    </div>
                    
                    <div class="card-body d-flex flex-column p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="cat-badge" style="background-color: <?= $catColor ?>15; color: <?= $catColor ?>; border: 1px solid <?= $catColor ?>40;">
                                <?= htmlspecialchars($d['cat_name']) ?>
                            </div>
                        </div>
                        
                        <h5 class="fw-bold text-truncate mb-3" style="color: #1e293b;" title="<?= htmlspecialchars($d['name']) ?>">
                            <span class="searchable-name" data-original="<?= htmlspecialchars($d['name']) ?>"><?= htmlspecialchars($d['name']) ?></span>
                        </h5>
                        
                        <div class="bg-slate-50 p-3 rounded-3 mb-4 border border-slate-100">
                            <div class="d-flex align-items-center mb-2 text-slate-600 small">
                                <i data-lucide="map-pin" class="w-4 h-4 me-2 text-danger flex-shrink-0"></i>
                                <span class="fw-medium text-truncate searchable-location" data-original="<?= htmlspecialchars($d['location'] ?? 'ไม่ระบุ') ?>">
                                    <?= htmlspecialchars($d['location'] ?? 'ไม่ระบุ') ?>
                                </span>
                            </div>
                            
                            <div class="d-flex align-items-center mb-2 text-slate-600 small">
                                <i data-lucide="network" class="w-4 h-4 me-2 text-primary flex-shrink-0"></i>
                                <span class="fw-medium font-monospace searchable-ip" data-original="<?= htmlspecialchars($d['ip_address']) ?> : <?= htmlspecialchars($d['port']) ?>">
                                    <?= htmlspecialchars($d['ip_address']) ?> : <?= htmlspecialchars($d['port']) ?>
                                </span>
                            </div>
                            
                            <div class="d-flex align-items-center mb-2 text-slate-600 small">
                                <i data-lucide="cpu" class="w-4 h-4 me-2 text-info flex-shrink-0"></i>
                                <span class="fw-medium">
                                    Slave ID: <span class="searchable-slave fw-bold text-dark" data-original="<?= htmlspecialchars($d['slave_id']) ?>"><?= htmlspecialchars($d['slave_id']) ?></span>
                                </span>
                            </div>

                            <div class="d-flex align-items-center text-slate-500 small pt-2 mt-2 border-top border-slate-200">
                                <i data-lucide="clock" class="w-3 h-3 me-2 text-slate-400 flex-shrink-0"></i>
                                <span>เพิ่ม: <span class="text-primary fw-medium"><?= timeAgoThai($d['created_at']) ?></span></span>
                            </div>
                        </div>
                        
                        <div class="mt-auto d-flex gap-2">
                            <a href="device_detail.php?id=<?= $d['id'] ?>" class="btn btn-action btn-monitor flex-grow-1 rounded-3 shadow-sm" title="เข้าดูข้อมูล Modbus">
                                <i data-lucide="activity" class="w-4 h-4"></i> Monitor
                            </a>
                            
                            <?php if($_SESSION['role'] === 'Admin' || $_SESSION['role'] === 'Operator'): ?>
                            <a href="device_edit.php?id=<?= $d['id'] ?>" class="btn btn-action btn-edit px-3 rounded-3 shadow-sm" title="แก้ไขตั้งค่าอุปกรณ์">
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </a>
                            <?php endif; ?>

                            <?php if($_SESSION['role'] === 'Admin'): ?>
                            <button onclick="deleteDevice(<?= $d['id'] ?>, '<?= htmlspecialchars(addslashes($d['name'])) ?>')" class="btn btn-action btn-delete px-3 rounded-3 shadow-sm" title="ลบอุปกรณ์">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <div id="emptyState" class="text-center py-5" style="display: none;">
            <i data-lucide="search-x" class="w-16 h-16 text-slate-300 mx-auto mb-3"></i>
            <h5 class="text-slate-500 fw-bold fs-4">ไม่พบอุปกรณ์ที่คุณกำลังค้นหา</h5>
            <p class="text-slate-400">ลองเปลี่ยนคำค้นหา หรือเปลี่ยนตัวกรองหมวดหมู่</p>
        </div>

    </div>
</div>

<script>
    lucide.createIcons();
    const deviceIds = <?= json_encode($device_ids) ?>;
    let checkedCount = 0;

    // 📡 ระบบเช็คสถานะการเชื่อมต่อ (Ping)
    async function checkAllDeviceStatus() {
        if(deviceIds.length === 0) {
            document.getElementById('syncText').innerHTML = "<span class='text-success'><i data-lucide='check-circle' class='w-4 h-4 inline-block me-1'></i>อัปเดตแล้ว</span>";
            lucide.createIcons(); return;
        }

        for (let id of deviceIds) {
            try {
                const res = await fetch('api/check_status.php', {
                    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: id })
                });
                const data = await res.json();
                
                if (data.status === 'success') {
                    const badge = document.getElementById(`badge-${id}`);
                    const card = document.querySelector(`.device-item[data-id="${id}"]`);
                    
                    card.setAttribute('data-status', data.live_status);
                    if(data.live_status === 'Online') {
                        badge.className = "status-badge online"; badge.querySelector('.status-text').innerText = "Online";
                    } else {
                        badge.className = "status-badge offline"; badge.querySelector('.status-text').innerText = "Offline";
                    }
                }
            } catch (e) { console.error("Error checking device " + id, e); }
            
            checkedCount++;
            if(checkedCount === deviceIds.length) {
                document.getElementById('syncText').innerHTML = "<span class='text-success'><i data-lucide='check-circle' class='w-4 h-4 inline-block me-1'></i>อัปเดตสถานะล่าสุดแล้ว</span>";
                lucide.createIcons(); applyFilters(); // เรียกฟิลเตอร์ซ้ำเผื่ออัปเดตสถานะเสร็จแล้วมีคนกดกรองไว้
            }
        }
    }

    document.addEventListener('DOMContentLoaded', () => { checkAllDeviceStatus(); });

    // 🖍️ ฟังก์ชันสำหรับหลีกเลี่ยงอักขระพิเศษใน Regex
    function escapeRegExp(string) {
        return string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    // 🖍️ ฟังก์ชันสวมโค้ด Highlight ลงไปใน Text
    function applyHighlight(element, searchTerm) {
        if (!element) return;
        const originalText = element.getAttribute('data-original');
        
        if (!searchTerm.trim()) {
            element.innerHTML = originalText;
            return;
        }

        const regex = new RegExp(`(${escapeRegExp(searchTerm)})`, 'gi');
        element.innerHTML = originalText.replace(regex, '<span class="highlight">$1</span>');
    }

    // 🔍 ⭐️ ฟังก์ชันการกรอง และ ไฮไลท์ข้อความ
    function applyFilters() {
        const activeCat = document.querySelector('.filter-btn.active').getAttribute('data-filter');
        const activeStatus = document.getElementById('statusFilter').value;
        const sortValue = document.getElementById('sortFilter').value;
        
        // รับค่าคำค้นหา
        const searchTerm = document.getElementById('searchInput').value.toLowerCase();
        const searchField = document.getElementById('searchField').value;

        const container = document.getElementById('deviceGrid');
        let items = Array.from(document.querySelectorAll('.device-item'));
        let visibleCount = 0;

        // การเรียงลำดับการ์ด
        items.sort((a, b) => {
            let idA = parseInt(a.getAttribute('data-id'));
            let idB = parseInt(b.getAttribute('data-id'));
            let statA = a.getAttribute('data-status');
            let statB = b.getAttribute('data-status');

            if(sortValue === 'newest') return idB - idA;
            if(sortValue === 'oldest') return idA - idB;
            if(statA === statB) return idB - idA; 
            return statA === 'Online' ? -1 : 1; 
        });

        items.forEach(item => container.appendChild(item));

        // วนลูปเช็คเงื่อนไขและจัดการเรื่อง Highlight
        items.forEach(item => {
            const matchCat = (activeCat === 'all' || item.getAttribute('data-cat') === activeCat);
            const matchStatus = (activeStatus === 'all' || item.getAttribute('data-status') === activeStatus);
            
            let matchSearch = true;
            
            // ดึง Element ของตัวอักษรแต่ละส่วนออกมา
            const nameEl = item.querySelector('.searchable-name');
            const locEl = item.querySelector('.searchable-location');
            const ipEl = item.querySelector('.searchable-ip');
            const slaveEl = item.querySelector('.searchable-slave');

            // 1. Reset การไฮไลท์ทั้งหมดกลับเป็นค่าออริจินัลก่อนเสมอ
            if(nameEl) nameEl.innerHTML = nameEl.getAttribute('data-original');
            if(locEl) locEl.innerHTML = locEl.getAttribute('data-original');
            if(ipEl) ipEl.innerHTML = ipEl.getAttribute('data-original');
            if(slaveEl) slaveEl.innerHTML = slaveEl.getAttribute('data-original');

            // 2. ถ้ามีการพิมพ์ข้อความค้นหา ให้ตรวจสอบ
            if (searchTerm.trim() !== '') {
                const nameStr = item.getAttribute('data-name');
                const locStr = item.getAttribute('data-location');
                const ipStr = item.getAttribute('data-ip');
                const slaveStr = item.getAttribute('data-slave');

                if (searchField === 'all') {
                    matchSearch = nameStr.includes(searchTerm) || locStr.includes(searchTerm) || ipStr.includes(searchTerm) || slaveStr.includes(searchTerm);
                } else if (searchField === 'name') { matchSearch = nameStr.includes(searchTerm); }
                else if (searchField === 'location') { matchSearch = locStr.includes(searchTerm); }
                else if (searchField === 'ip') { matchSearch = ipStr.includes(searchTerm); }
                else if (searchField === 'slave') { matchSearch = slaveStr.includes(searchTerm); }
            }

            // 3. แสดง/ซ่อน การ์ดตามเงื่อนไขที่ตรงกันทั้งหมด
            if (matchCat && matchStatus && matchSearch) {
                item.style.display = 'block'; 
                visibleCount++; 
                setTimeout(() => item.style.opacity = "1", 10);

                // 4. ถ้าผ่านเงื่อนไขมาได้ และมีการค้นหา ให้ทำการ Highlight ตัวอักษร
                if (searchTerm.trim() !== '') {
                    const originalTerm = document.getElementById('searchInput').value; // เอาคำพิมพ์จริงๆ (ตัวพิมพ์เล็ก-ใหญ่ตามผู้ใช้)
                    
                    if (searchField === 'all' || searchField === 'name') applyHighlight(nameEl, originalTerm);
                    if (searchField === 'all' || searchField === 'location') applyHighlight(locEl, originalTerm);
                    if (searchField === 'all' || searchField === 'ip') applyHighlight(ipEl, originalTerm);
                    if (searchField === 'all' || searchField === 'slave') applyHighlight(slaveEl, originalTerm);
                }

            } else {
                item.style.opacity = "0"; 
                setTimeout(() => item.style.display = 'none', 300);
            }
        });

        // แสดงกล่องแจ้งเตือนถ้าหาไม่เจอ
        document.getElementById('emptyState').style.display = visibleCount === 0 ? 'block' : 'none';
    }

    // กดปุ่มหมวดหมู่
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            e.target.classList.add('active'); 
            applyFilters();
        });
    });

    // 🗑️ ฟังก์ชันลบอุปกรณ์
    function deleteDevice(id, name) {
        Swal.fire({
            title: 'ยืนยันการลบอุปกรณ์?', html: `คุณกำลังจะลบ <b>${name}</b><br><span style="color:#ef4444; font-size: 0.9em; font-weight: 500;">*ข้อมูลประวัติจะถูกลบทิ้งถาวร!</span>`,
            icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', cancelButtonColor: '#94a3b8', confirmButtonText: 'ลบข้อมูล', cancelButtonText: 'ยกเลิก', border: 'border-radius: 1rem;'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('api/delete_device.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: id }) })
                .then(res => res.json()).then(data => { if(data.status === 'success') location.reload(); });
            }
        });
    }
</script>
</body>
</html>