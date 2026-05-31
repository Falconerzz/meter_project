<?php
session_start();
if(!isset($_SESSION['user_id'])){ header("Location: index.php"); exit; }
require 'db.php';

// ดึงข้อมูลชั้นทั้งหมด เรียงตาม sort_order
$floors_result = $conn->query("SELECT * FROM floors ORDER BY sort_order ASC, id ASC");
$floors = [];
$current_floor_id = isset($_GET['floor']) ? intval($_GET['floor']) : 0;

while($f = $floors_result->fetch_assoc()) {
    $floors[] = $f;
    if($current_floor_id === 0) $current_floor_id = $f['id']; // เซ็ตชั้นแรกเป็นค่าเริ่มต้น
}

$current_floor = null;
foreach($floors as $f) {
    if($f['id'] == $current_floor_id) { $current_floor = $f; break; }
}

// ดึงข้อมูลอุปกรณ์
$placed_devices = [];
$unplaced_devices = [];

$dev_sql = "SELECT id, name, location, image, ip_address, port, slave_id, map_x, map_y, floor_id, status FROM devices ORDER BY name ASC";
$dev_result = $conn->query($dev_sql);

while($d = $dev_result->fetch_assoc()) {
    if($d['map_x'] !== null && $d['map_y'] !== null && $d['floor_id'] == $current_floor_id) {
        $placed_devices[] = $d;
    } else if ($d['map_x'] === null && $d['map_y'] === null) {
        $unplaced_devices[] = $d;
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Interactive Floor Plan | BMS Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/4.6.0/fabric.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fabric-eraser-brush@1.0.1/dist/fabric.eraser.min.js"></script>
    
    <style> 
        body { font-family: 'Kanit', sans-serif; background-color: #f8fafc; color: #1e293b; overflow-x: hidden; } 
        
        /* พื้นที่แผนที่และระบบ Zoom */
        .map-outer-wrapper { width: 100%; height: 750px; background: #cbd5e1; border-radius: 1rem; border: 2px solid #94a3b8; overflow: hidden; position: relative; }
        #zoomWrapper { position: absolute; top: 0; left: 0; width: 100%; height: 100%; transform-origin: 0 0; transition: transform 0.1s ease-out; }
        
        .map-container { position: absolute; width: 2400px; height: 1600px; left: -600px; top: -400px; background-color: #ffffff; box-shadow: 0 10px 50px rgba(0,0,0,0.1); background-image: radial-gradient(#e2e8f0 2px, transparent 2px); background-size: 40px 40px; }
        .canvas-container { position: absolute !important; top: 0; left: 0; z-index: 1; }
        
        /* 🧭 เข็มทิศ (Compass Guide) */
        .compass-container { position: absolute; top: 20px; right: 20px; width: 60px; height: 60px; background: rgba(255,255,255,0.9); border-radius: 50%; box-shadow: 0 4px 15px rgba(0,0,0,0.15); border: 2px solid #cbd5e1; z-index: 50; pointer-events: none; display: flex; align-items: center; justify-content: center; font-family: monospace; font-weight: bold; color: #475569; backdrop-filter: blur(4px); }
        .compass-n { position: absolute; top: 4px; font-size: 13px; color: #ef4444; font-weight: 800; }
        .compass-s { position: absolute; bottom: 4px; font-size: 11px; }
        .compass-e { position: absolute; right: 6px; font-size: 11px; }
        .compass-w { position: absolute; left: 6px; font-size: 11px; }
        .compass-center { width: 8px; height: 8px; background: #64748b; border-radius: 50%; }

        /* 📍 หมุดอุปกรณ์ */
        .map-pin { position: absolute; transform: translate(-50%, -100%); cursor: pointer; z-index: 10; display: flex; flex-direction: column; align-items: center; transition: filter 0.2s; }
        .map-pin:hover { z-index: 100; filter: brightness(1.1); }
        .edit-mode .map-pin { cursor: grab; }
        .edit-mode .map-pin:active { cursor: grabbing; opacity: 0.8; }

        .pin-icon { width: 45px; height: 45px; border-radius: 50%; background: white; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 10px rgba(0,0,0,0.2); position: relative; border: 3px solid white; transition: all 0.3s; }
        .pin-icon::after { content: ''; position: absolute; bottom: -10px; left: 50%; transform: translateX(-50%); border-width: 10px 8px 0; border-style: solid; border-color: white transparent transparent; display: block; width: 0; transition: border-color 0.3s; }
        
        .pin-label { background: rgba(15, 23, 42, 0.95); color: white; padding: 0.4rem 0.8rem; border-radius: 0.5rem; margin-top: 12px; white-space: nowrap; pointer-events: none; box-shadow: 0 4px 15px rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.1); line-height: 1.3; }

        .pin-online .pin-icon { border-color: #10b981; color: #10b981; }
        .pin-offline .pin-icon { border-color: #ef4444; color: #ef4444; }
        .pin-pulse::before { content: ''; position: absolute; width: 100%; height: 100%; background-color: #ef4444; border-radius: 50%; z-index: -1; animation: pulse-ring 1.5s cubic-bezier(0.215, 0.61, 0.355, 1) infinite; }
        @keyframes pulse-ring { 0% { transform: scale(0.9); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); } 70% { transform: scale(1.5); box-shadow: 0 0 0 15px rgba(239, 68, 68, 0); } 100% { transform: scale(0.9); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); } }

        /* UI กล่องอุปกรณ์รอจัดวาง */
        .unplaced-list { max-height: 600px; overflow-y: auto; }
        .unplaced-item { cursor: pointer; transition: all 0.2s; border: 1px solid #e2e8f0; background: #fff; }
        .unplaced-item:hover { border-color: #3b82f6; background-color: #eff6ff; transform: translateY(-2px); box-shadow: 0 4px 6px rgba(0,0,0,0.05); }

        /* 🎨 แถบเครื่องมือวาดรูป */
        .draw-toolbar { display: none; background: #ffffff; padding: 0.75rem 1rem; border-radius: 1rem; box-shadow: 0 10px 25px rgba(0,0,0,0.1); margin-bottom: 1rem; align-items: center; gap: 0.8rem; border: 1px solid #e2e8f0; flex-wrap: wrap; position: sticky; top: 0; z-index: 1000; }
        .tool-group { display: flex; align-items: center; gap: 0.3rem; border-right: 2px solid #e2e8f0; padding-right: 0.8rem; }
        .tool-group:last-child { border-right: none; padding-right: 0; }
        
        .tool-btn { background: transparent; border: 1px solid transparent; padding: 0.4rem 0.6rem; border-radius: 0.5rem; color: #475569; transition: all 0.2s; display: flex; flex-direction: column; align-items: center; justify-content: center; font-size: 0.7rem; font-weight: 600; min-width: 55px; }
        .tool-btn i { margin-bottom: 0.2rem; }
        .tool-btn:hover { background: #f1f5f9; color: #0f172a; }
        .tool-btn.active { background: #eff6ff; color: #2563eb; border-color: #bfdbfe; }
        .tool-btn.eraser.active { background: #fef2f2; color: #ef4444; border-color: #fecaca; }
        .tool-btn.danger { color: #ef4444; }
        .tool-btn.danger:hover { background: #fef2f2; color: #dc2626; border-color: #fecaca; }

        .setting-input { display: flex; flex-direction: column; align-items: center; font-size: 0.7rem; font-weight: 600; color: #475569; }
        .color-picker { width: 30px; height: 30px; padding: 0; border: none; border-radius: 50%; cursor: pointer; overflow: hidden; }
        .color-picker::-webkit-color-swatch-wrapper { padding: 0; }
        .color-picker::-webkit-color-swatch { border: 2px solid #cbd5e1; border-radius: 50%; }
        input[type="range"] { width: 70px; accent-color: #3b82f6; }
        .font-size-input { width: 50px; text-align: center; border: 1px solid #cbd5e1; border-radius: 0.3rem; padding: 0.1rem; font-size: 0.8rem; }

        /* แท็บเลือกชั้นแบบ Drag & Drop */
        .floor-tabs { display: flex; align-items: center; gap: 0.5rem; overflow-x: auto; padding-bottom: 0.5rem; border-bottom: 2px solid #e2e8f0; margin-bottom: 1rem; }
        .floor-tab-wrapper { display: flex; align-items: center; transition: transform 0.2s; }
        .floor-tab-wrapper.dragging { opacity: 0.5; transform: scale(0.95); }
        .floor-tab { padding: 0.5rem 1.5rem; background: transparent; border: 1px solid transparent; border-radius: 50rem; font-weight: 600; color: #64748b; transition: all 0.2s; white-space: nowrap; text-decoration: none; display: flex; align-items: center; gap: 0.4rem; cursor: pointer; }
        .floor-tab:hover { background: #f1f5f9; color: #0f172a; }
        .floor-tab.active { background: #eff6ff; color: #3b82f6; border-color: #bfdbfe; }
        
        .drag-handle { cursor: grab; padding: 0 0.5rem; color: #cbd5e1; display: none; }
        .floor-tab-wrapper:hover .drag-handle { display: block; color: #94a3b8; }
        .drag-handle:active { cursor: grabbing; }

        .edit-name-btn { background: none; border: none; color: #94a3b8; cursor: pointer; padding: 0 5px; margin-left: 5px; transition: color 0.2s; display: none; }
        .floor-tab.active .edit-name-btn { display: inline-block; }
        .edit-name-btn:hover { color: #3b82f6; }

        /* 🖱️ Context Menu (คลิกขวา) */
        .context-menu { position: fixed; background: white; border-radius: 0.5rem; box-shadow: 0 10px 25px rgba(0,0,0,0.2); border: 1px solid #e2e8f0; padding: 0.5rem 0; z-index: 9999; min-width: 160px; display: none; }
        .context-menu-item { padding: 0.5rem 1rem; cursor: pointer; display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; color: #334155; font-weight: 500; transition: background 0.2s; }
        .context-menu-item:hover { background: #f1f5f9; color: #0f172a; }
        .context-menu-divider { height: 1px; background: #e2e8f0; margin: 0.3rem 0; }

        /* 🪟 Modal Iframe */
        .modal-xl-custom { max-width: 90%; }
        .device-iframe { width: 100%; height: 80vh; border: none; border-radius: 0 0 1rem 1rem; background: #0f172a; }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div class="main-content p-4">
    <div class="container-fluid">
        
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-3">
            <div>
                <h3 class="fw-bold mb-1"><i data-lucide="layout-template" class="w-6 h-6 inline-block me-2 text-primary"></i> แผนผังอาคาร (Floor Planner)</h3>
                <p class="text-muted small mb-0">เครื่องมือวาดแผนผัง จัดวางอุปกรณ์ และซูมเข้า/ออกได้อิสระ</p>
            </div>
            
            <div class="d-flex gap-2">
                <span class="badge bg-light text-dark border p-2 d-flex align-items-center">
                    <i data-lucide="mouse" class="w-4 h-4 me-2 text-muted"></i> ลูกกลิ้ง=ซูม | เลือกรูปมือ+คลิกซ้าย=เลื่อนฉาก
                </span>
                <?php if($_SESSION['role'] === 'Admin'): ?>
                <button onclick="addFloor()" class="btn btn-outline-primary rounded-pill shadow-sm fw-bold px-3">
                    <i data-lucide="layers" class="w-4 h-4 inline-block me-1"></i> เพิ่มชั้นใหม่
                </button>
                <button id="editModeBtn" class="btn btn-warning rounded-pill shadow-sm fw-bold px-4" onclick="toggleEditMode()">
                    <i data-lucide="edit-2" class="w-4 h-4 inline-block me-1"></i> เข้าสู่โหมดแก้ไขแผนผัง
                </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="floor-tabs" id="floorTabsContainer">
            <?php foreach($floors as $index => $f): ?>
                <div class="floor-tab-wrapper" draggable="true" data-id="<?= $f['id'] ?>">
                    <a href="?floor=<?= $f['id'] ?>" class="floor-tab <?= ($f['id'] == $current_floor_id) ? 'active' : '' ?>">
                        <i data-lucide="box" class="w-4 h-4"></i> <span id="floorNameText-<?= $f['id'] ?>"><?= htmlspecialchars($f['name']) ?></span>
                        
                        <?php if($_SESSION['role'] === 'Admin' && $f['id'] == $current_floor_id): ?>
                            <button onclick="editFloorName(<?= $f['id'] ?>, '<?= htmlspecialchars(addslashes($f['name'])) ?>'); return false;" class="edit-name-btn" title="แก้ไขชื่อชั้น">
                                <i data-lucide="pencil" class="w-3 h-3"></i>
                            </button>
                        <?php endif; ?>
                    </a>

                    <?php if($_SESSION['role'] === 'Admin'): ?>
                        <i data-lucide="grip-vertical" class="w-4 h-4 drag-handle" title="ลากเพื่อสลับตำแหน่งชั้น"></i>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="row g-4">
            <div class="col-lg-9">
                
                <div class="draw-toolbar" id="drawToolbar">
                    
                    <div class="tool-group">
                        <button class="tool-btn active" id="btnPan" onclick="setMode('pan')" title="เลื่อนแผนที่ (คลิกซ้ายค้าง)">
                            <i data-lucide="hand" class="w-5 h-5"></i> เลื่อนฉาก
                        </button>
                        <button class="tool-btn" id="btnSelect" onclick="setMode('select')" title="เลือกและย้ายรูปทรง">
                            <i data-lucide="mouse-pointer-2" class="w-5 h-5"></i> เลือกร่าง
                        </button>
                        <button class="tool-btn" id="btnDraw" onclick="setMode('draw')" title="วาดเส้นอิสระ">
                            <i data-lucide="pencil" class="w-5 h-5"></i> ดินสอ
                        </button>
                        <button class="tool-btn eraser" id="btnEraser" onclick="setMode('eraser')" title="ลบเจาะทะลุเนื้อรูปทรง">
                            <i data-lucide="eraser" class="w-5 h-5"></i> ยางลบ
                        </button>
                    </div>
                    
                    <div class="tool-group">
                        <button class="tool-btn" onclick="addShape('rect')"><i data-lucide="square" class="w-5 h-5"></i> สี่เหลี่ยม</button>
                        <button class="tool-btn" onclick="addShape('circle')"><i data-lucide="circle" class="w-5 h-5"></i> วงกลม</button>
                        <button class="tool-btn" onclick="addShape('triangle')"><i data-lucide="triangle" class="w-5 h-5"></i> สามเหลี่ยม</button>
                        <button class="tool-btn" onclick="addShape('line')"><i data-lucide="minus" class="w-5 h-5"></i> เส้นตรง</button>
                        <button class="tool-btn" onclick="addShape('text')"><i data-lucide="type" class="w-5 h-5"></i> ข้อความ</button>
                    </div>

                    <div class="tool-group gap-3">
                        <div class="setting-input"><label>สีพื้น</label><input type="color" id="fillColor" class="color-picker" value="#transparent"></div>
                        <div class="setting-input"><label>สีเส้น</label><input type="color" id="strokeColor" class="color-picker" value="#334155"></div>
                        <div class="setting-input"><label>หนา: <span id="lineWidthVal">4</span></label><input type="range" id="lineWidth" min="1" max="20" value="4"></div>
                        <div class="setting-input"><label>ขนาดอักษร</label><input type="number" id="fontSize" class="font-size-input" value="24" onchange="updateFontSize()"></div>
                    </div>

                    <div class="tool-group ms-auto border-0 pe-0">
                        <button class="tool-btn danger" onclick="deleteSelected()"><i data-lucide="trash-2" class="w-5 h-5"></i> ลบที่เลือก</button>
                        <button class="tool-btn" style="background:#10b981; color:white; border-radius: 0.5rem; padding: 0.5rem 1.5rem;" onclick="saveFloorPlan()">
                            <i data-lucide="save" class="w-5 h-5"></i> บันทึกแผนผัง
                        </button>
                    </div>
                </div>

                <div class="card border-0 rounded-4 shadow-sm h-100">
                    <div class="card-body p-0">
                        <div class="map-outer-wrapper" id="mapOuter">
                            
                            <div class="compass-container">
                                <div class="compass-n">N</div>
                                <div class="compass-s">S</div>
                                <div class="compass-e">E</div>
                                <div class="compass-w">W</div>
                                <div class="compass-center"></div>
                            </div>

                            <div id="zoomWrapper">
                                <div id="mapContainer" class="map-container">
                                    <canvas id="floorCanvas"></canvas>

                                    <?php foreach($placed_devices as $pd): 
                                        $status_class = ($pd['status'] === 'Online') ? 'pin-online' : 'pin-offline pin-pulse';
                                    ?>
                                    <div class="map-pin <?= $status_class ?>" id="pin-<?= $pd['id'] ?>" style="left: <?= $pd['map_x'] ?>%; top: <?= $pd['map_y'] ?>%;" 
                                         data-id="<?= $pd['id'] ?>" data-name="<?= htmlspecialchars($pd['name']) ?>">
                                        <div class="pin-icon"><i data-lucide="cpu" class="w-5 h-5"></i></div>
                                        <div class="pin-label text-center">
                                            <div class="fw-bold" style="font-size: 0.85rem; color: #fff;"><?= htmlspecialchars($pd['name']) ?></div>
                                            <div style="font-size: 0.7rem; color: #94a3b8; font-family: monospace; margin-top:3px;">
                                                <i data-lucide="network" style="width:12px; height:12px; display:inline-block;"></i> <?= htmlspecialchars($pd['ip_address']) ?>:<?= $pd['port'] ?>
                                            </div>
                                            <div style="font-size: 0.7rem; color: #94a3b8; margin-top:2px;">
                                                <i data-lucide="cpu" style="width:12px; height:12px; display:inline-block;"></i> Slave: <?= htmlspecialchars($pd['slave_id']) ?>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>

                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3">
                <div class="card border-0 rounded-4 shadow-sm h-100 d-flex flex-column">
                    <div class="card-header bg-white border-bottom p-3">
                        <h6 class="fw-bold mb-2 text-slate-700"><i data-lucide="list-plus" class="w-4 h-4 inline-block me-1"></i> อุปกรณ์ที่รอจัดวาง</h6>
                        <div class="input-group input-group-sm shadow-sm">
                            <span class="input-group-text bg-light border-slate-200"><i data-lucide="search" class="w-3 h-3"></i></span>
                            <input type="text" id="searchUnplaced" class="form-control border-slate-200" placeholder="ค้นหาชื่อ, IP..." onkeyup="filterUnplaced()">
                        </div>
                    </div>
                    
                    <div class="card-body p-2 unplaced-list flex-grow-1" id="unplacedList">
                        <?php if(count($unplaced_devices) > 0): ?>
                            <?php foreach($unplaced_devices as $ud): 
                                $img = filter_var($ud['image'], FILTER_VALIDATE_URL) ? $ud['image'] : "assets/uploads/" . $ud['image'];
                            ?>
                            <div class="unplaced-item p-3 mb-2 rounded-3 d-flex flex-column" data-name="<?= strtolower($ud['name']) ?>" data-ip="<?= strtolower($ud['ip_address']) ?>">
                                <div class="d-flex align-items-start gap-3 mb-2">
                                    <img src="<?= $img ?>" class="rounded-3 border" style="width: 40px; height: 40px; object-fit: contain; background: #fff;" onerror="this.src='https://via.placeholder.com/40'">
                                    <div>
                                        <div class="fw-bold text-dark lh-sm"><?= htmlspecialchars($ud['name']) ?></div>
                                        <div class="small text-muted mt-1"><i data-lucide="network" class="w-3 h-3 inline-block"></i> <?= $ud['ip_address'] ?>:<?= $ud['port'] ?></div>
                                        <div class="small text-muted"><i data-lucide="cpu" class="w-3 h-3 inline-block"></i> Slave: <?= $ud['slave_id'] ?></div>
                                    </div>
                                </div>
                                <?php if($_SESSION['role'] === 'Admin'): ?>
                                <button class="btn btn-sm btn-primary w-100 fw-medium mt-auto" onclick="addPinToMap(<?= $ud['id'] ?>)">
                                    <i data-lucide="pin" class="w-3 h-3 inline-block"></i> ปักหมุดที่ชั้นนี้
                                </button>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center p-4 text-muted small mt-5">
                                <i data-lucide="check-circle" class="w-10 h-10 mx-auto mb-2 text-success opacity-50"></i><br>
                                จัดวางอุปกรณ์ครบทุกตัวแล้ว
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if($_SESSION['role'] === 'Admin'): ?>
                    <div class="card-footer bg-white border-top p-3">
                        <button onclick="deleteCurrentFloor()" class="btn btn-outline-danger w-100 fw-bold"><i data-lucide="trash" class="w-4 h-4 inline-block me-1"></i> ลบชั้นนี้ทิ้งถาวร</button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<div id="contextMenu" class="context-menu">
    <div class="context-menu-item" onclick="toggleLockShape()"><i data-lucide="lock" class="w-4 h-4"></i> <span id="lockText">ล็อครูปทรง</span></div>
    <div class="context-menu-divider"></div>
    <div class="context-menu-item" onclick="arrangeShape('front')"><i data-lucide="bring-to-front" class="w-4 h-4"></i> นำมาไว้หน้าสุด</div>
    <div class="context-menu-item" onclick="arrangeShape('back')"><i data-lucide="send-to-back" class="w-4 h-4"></i> ย้ายไปหลังสุด</div>
</div>

<div class="modal fade" id="deviceModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-xl modal-xl-custom">
    <div class="modal-content border-0 rounded-4 shadow-lg bg-dark">
      <div class="modal-header border-bottom border-secondary pb-3 pt-3 px-4" style="background: #0f172a; border-radius: 1rem 1rem 0 0;">
        <h5 class="modal-title fw-bold text-white"><i data-lucide="activity" class="w-5 h-5 inline-block me-2 text-primary"></i> <span id="modalDevName">Device Monitor</span></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-0">
        <iframe id="deviceIframe" class="device-iframe" src=""></iframe>
      </div>
    </div>
  </div>
</div>

<script>
    lucide.createIcons();
    
    const CURRENT_FLOOR_ID = <?= $current_floor_id ?>;
    let isEditMode = false;
    let mapOuter = document.getElementById('mapOuter');
    let zoomWrapper = document.getElementById('zoomWrapper');
    let mapContainer = document.getElementById('mapContainer');
    let currentMode = 'pan'; 

    // ==========================================
    // 🔎 1. ระบบ Zoom & เลื่อนฉาก (Pan) แบบเข้มงวด
    // ==========================================
    let scale = 0.5; 
    let panX = 0, panY = 0;
    let isPanning = false, startPanX = 0, startPanY = 0;

    panX = (mapOuter.clientWidth - (2400 * scale)) / 2;
    panY = (mapOuter.clientHeight - (1600 * scale)) / 2;
    applyTransform();

    mapOuter.addEventListener('wheel', (e) => {
        e.preventDefault();
        const delta = e.deltaY > 0 ? -0.05 : 0.05;
        const newScale = Math.min(Math.max(0.2, scale + delta), 3);
        const rect = mapOuter.getBoundingClientRect();
        const mouseX = e.clientX - rect.left;
        const mouseY = e.clientY - rect.top;
        panX = mouseX - (mouseX - panX) * (newScale / scale);
        panY = mouseY - (mouseY - panY) * (newScale / scale);
        scale = newScale;
        applyTransform();
    });

    function startPanning(clientX, clientY) {
        isPanning = true;
        mapOuter.style.cursor = 'grabbing';
        startPanX = clientX - panX;
        startPanY = clientY - panY;
    }

    // ⭐️ อนุญาตให้เลื่อนแผนที่ เฉพาะตอนอยู่โหมด 'รูปมือ' เท่านั้น
    mapOuter.addEventListener('mousedown', (e) => {
        if (e.button !== 0) return; 
        if (e.target.closest('.map-pin') || e.target.closest('.context-menu') || e.target.closest('.compass-container')) return; 
        if (e.target.tagName.toLowerCase() === 'canvas') return; 
        
        if (currentMode === 'pan') {
            startPanning(e.clientX, e.clientY);
        }
    });

    document.addEventListener('mousemove', (e) => {
        if (isPanning) {
            panX = e.clientX - startPanX;
            panY = e.clientY - startPanY;
            applyTransform();
        }
    });

    document.addEventListener('mouseup', () => { 
        if (isPanning) {
            isPanning = false; 
            mapOuter.style.cursor = (currentMode === 'pan') ? 'grab' : 'default'; 
        }
    });

    function applyTransform() {
        zoomWrapper.style.transform = `translate(${panX}px, ${panY}px) scale(${scale})`;
    }


    // ==========================================
    // 🎨 2. ระบบ Fabric.js (วาดแผนผัง & ยางลบเจาะทะลุแท้)
    // ==========================================
    const canvas = new fabric.Canvas('floorCanvas', { width: 2400, height: 1600, selection: false, preserveObjectStacking: true });
    
    let currentFill = 'transparent'; 
    let currentStroke = '#334155'; 
    let currentStrokeWidth = 4;

    // ⭐️ โหลดข้อมูลเก่า 
    let floorDataRaw = <?= json_encode($current_floor['floor_plan_data'] ?? null) ?>;
    if (floorDataRaw) {
        canvas.loadFromJSON(floorDataRaw, function() {
            canvas.getObjects().forEach(o => { 
                o.set('selectable', false); 
                o.set('evented', false); 
                if(o.customLocked) {
                    o.set('lockMovementX', true).set('lockMovementY', true);
                    o.set('lockRotation', true).set('lockScalingX', true).set('lockScalingY', true);
                    o.set('hasControls', false);
                }
            });
            canvas.renderAll();
        });
    }

    const fillPicker = document.getElementById('fillColor');
    const strokePicker = document.getElementById('strokeColor');
    const widthSlider = document.getElementById('lineWidth');
    const fontSizeInput = document.getElementById('fontSize');

    fillPicker.addEventListener('input', (e) => { currentFill = e.target.value; updateActiveObject('fill', currentFill); });
    strokePicker.addEventListener('input', (e) => { currentStroke = e.target.value; if(canvas.freeDrawingBrush) canvas.freeDrawingBrush.color = currentStroke; updateActiveObject('stroke', currentStroke); });
    
    widthSlider.addEventListener('input', (e) => { 
        currentStrokeWidth = parseInt(e.target.value); 
        document.getElementById('lineWidthVal').innerText = currentStrokeWidth; 
        if(canvas.freeDrawingBrush) canvas.freeDrawingBrush.width = currentMode === 'eraser' ? currentStrokeWidth * 5 : currentStrokeWidth;
        if(currentMode !== 'eraser') updateActiveObject('strokeWidth', currentStrokeWidth); 
    });
    
    function updateFontSize() { const size = parseInt(fontSizeInput.value); const obj = canvas.getActiveObject(); if(obj && obj.type === 'i-text') { obj.set('fontSize', size); canvas.renderAll(); } }
    function updateActiveObject(prop, val) { const obj = canvas.getActiveObject(); if(obj) { if(prop === 'stroke' && obj.type === 'i-text') obj.set('fill', val); else obj.set(prop, val); canvas.renderAll(); } }

    canvas.on('selection:created', updateToolbar);
    canvas.on('selection:updated', updateToolbar);
    function updateToolbar(e) {
        const obj = e.selected[0];
        if(!obj) return;
        if(obj.fill && obj.fill !== 'transparent') fillPicker.value = obj.fill;
        if(obj.stroke) strokePicker.value = obj.stroke;
        if(obj.strokeWidth) { widthSlider.value = obj.strokeWidth; document.getElementById('lineWidthVal').innerText = obj.strokeWidth; }
        if(obj.fontSize) fontSizeInput.value = obj.fontSize;
    }

    // ⭐️ ล็อกให้คลิกเลื่อนฉากบน Canvas ได้เฉพาะตอนโหมด "รูปมือ"
    canvas.on('mouse:down', function(opt) {
        if (opt.e.button === 2) {
            if (isEditMode && opt.target) showContextMenu(opt.e.clientX, opt.e.clientY, opt.target);
            return;
        }
        hideContextMenu();
        if (opt.e.button !== 0) return; 

        if (currentMode === 'pan') {
            startPanning(opt.e.clientX, opt.e.clientY);
        }
    });

    // เปลี่ยนโหมดการทำงาน
    function setMode(mode) {
        currentMode = mode;
        document.querySelectorAll('.tool-btn').forEach(btn => btn.classList.remove('active'));
        
        canvas.isDrawingMode = false;
        canvas.selection = false;
        mapOuter.style.cursor = 'default';
        canvas.defaultCursor = 'default';
        
        canvas.getObjects().forEach(o => { 
            if(mode !== 'select' || o.customLocked) {
                o.set('selectable', false); 
                o.set('evented', true); 
            } else {
                o.set('selectable', true); 
                o.set('evented', true);
            }
        });

        if(mode === 'pan') {
            document.getElementById('btnPan').classList.add('active');
            mapOuter.style.cursor = 'grab';
            canvas.defaultCursor = 'grab';
        } else if(mode === 'select') {
            document.getElementById('btnSelect').classList.add('active');
            canvas.selection = true;
        } else if(mode === 'draw') {
            document.getElementById('btnDraw').classList.add('active');
            canvas.isDrawingMode = true;
            canvas.freeDrawingBrush = new fabric.PencilBrush(canvas);
            canvas.freeDrawingBrush.color = currentStroke;
            canvas.freeDrawingBrush.width = currentStrokeWidth;
        } else if(mode === 'eraser') {
            document.getElementById('btnEraser').classList.add('active');
            canvas.isDrawingMode = true;
            
            // 🧽 ใช้ EraserBrush ของแท้จากไลบรารี
            if (fabric.EraserBrush) {
                canvas.freeDrawingBrush = new fabric.EraserBrush(canvas);
                canvas.freeDrawingBrush.width = currentStrokeWidth * 5; 
            } else {
                Swal.fire('ข้อผิดพลาด', 'ไลบรารียางลบไม่ทำงาน เปลี่ยนเป็นวาดเส้นแทน', 'error');
                setMode('select');
            }
        }
    }

    function addShape(type) {
        setMode('select'); 
        let obj;
        const centerLeft = ((-panX + (mapOuter.clientWidth / 2)) / scale);
        const centerTop = ((-panY + (mapOuter.clientHeight / 2)) / scale);

        if (type === 'rect') obj = new fabric.Rect({ left: centerLeft - 100, top: centerTop - 75, width: 200, height: 150, fill: currentFill, stroke: currentStroke, strokeWidth: currentStrokeWidth });
        else if (type === 'circle') obj = new fabric.Circle({ left: centerLeft - 50, top: centerTop - 50, radius: 50, fill: currentFill, stroke: currentStroke, strokeWidth: currentStrokeWidth });
        else if (type === 'triangle') obj = new fabric.Triangle({ left: centerLeft - 50, top: centerTop - 50, width: 100, height: 100, fill: currentFill, stroke: currentStroke, strokeWidth: currentStrokeWidth });
        else if (type === 'line') obj = new fabric.Line([centerLeft - 100, centerTop, centerLeft + 100, centerTop], { stroke: currentStroke, strokeWidth: currentStrokeWidth, padding: 10 });
        else if (type === 'text') obj = new fabric.IText('ข้อความ', { left: centerLeft - 50, top: centerTop - 15, fontFamily: 'Kanit', fontSize: parseInt(fontSizeInput.value), fill: currentStroke, fontWeight: 'bold' });

        if(obj) { canvas.add(obj); canvas.setActiveObject(obj); }
    }

    function deleteSelected() { const obj = canvas.getActiveObject(); if(obj) canvas.remove(obj); }

    function saveFloorPlan() {
        if(!isEditMode) return; 
        // ⭐️ บันทึก customLocked และ clipPath (รอยแหว่งจากยางลบ) ลงฐานข้อมูลด้วย
        const planJson = JSON.stringify(canvas.toJSON(['customLocked', 'eraser', 'clipPath']));
        
        fetch('api/save_floor.php', {
            method: 'POST', headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ id: CURRENT_FLOOR_ID, plan_data: planJson })
        }).then(res => res.json()).then(data => {
            if(data.status === 'success') Swal.fire({toast: true, position: 'top-end', icon: 'success', title: 'บันทึกแผนผังเรียบร้อย', showConfirmButton: false, timer: 2000});
        });
    }

    // ==========================================
    // 🖱️ 3. ระบบ Context Menu (คลิกขวารูปทรงเพื่อล็อค)
    // ==========================================
    let targetObject = null;
    
    mapOuter.addEventListener('contextmenu', e => e.preventDefault());

    function showContextMenu(x, y, obj) {
        targetObject = obj;
        const menu = document.getElementById('contextMenu');
        menu.style.display = 'block';
        menu.style.left = x + 'px';
        menu.style.top = y + 'px';
        document.getElementById('lockText').innerText = obj.customLocked ? "ปลดล็อครูปทรง" : "ล็อครูปทรงนี้";
    }

    function hideContextMenu() { document.getElementById('contextMenu').style.display = 'none'; }
    document.addEventListener('click', (e) => { if(e.button !== 2) hideContextMenu(); });

    function toggleLockShape() {
        if(!targetObject) return;
        const isLocked = !targetObject.customLocked; 
        
        targetObject.set({
            selectable: !isLocked,
            evented: true, 
            lockMovementX: isLocked, lockMovementY: isLocked,
            lockRotation: isLocked, lockScalingX: isLocked, lockScalingY: isLocked,
            hasControls: !isLocked,
            hoverCursor: isLocked ? 'default' : 'move'
        });
        
        targetObject.customLocked = isLocked;
        canvas.discardActiveObject();
        canvas.renderAll();
        hideContextMenu();
        Swal.fire({toast: true, position: 'top-end', icon: 'success', title: isLocked ? 'ล็อครูปทรงแล้ว' : 'ปลดล็อคแล้ว', showConfirmButton: false, timer: 1500});
    }

    function arrangeShape(action) {
        if(!targetObject) return;
        if(action === 'front') canvas.bringToFront(targetObject);
        if(action === 'back') canvas.sendToBack(targetObject);
        canvas.renderAll();
        hideContextMenu();
    }

    // ==========================================
    // 📍 4. ระบบลากหมุด และ Modal Popup
    // ==========================================
    let draggedPin = null;
    let isDraggingPin = false; 
    let pStartX = 0, pStartY = 0;

    function toggleEditMode() {
        isEditMode = !isEditMode;
        const btn = document.getElementById('editModeBtn');
        const toolbar = document.getElementById('drawToolbar');
        
        if(isEditMode) {
            btn.classList.replace('btn-warning', 'btn-success');
            btn.innerHTML = '<i data-lucide="check-circle" class="w-4 h-4 inline-block me-1"></i> ปิดและบันทึก (Save & Close)';
            mapContainer.classList.add('edit-mode');
            toolbar.style.display = 'flex';
            setMode('select'); 
        } else {
            btn.classList.replace('btn-success', 'btn-warning');
            btn.innerHTML = '<i data-lucide="edit-2" class="w-4 h-4 inline-block me-1"></i> เข้าสู่โหมดแก้ไขแผนผัง';
            mapContainer.classList.remove('edit-mode');
            toolbar.style.display = 'none';
            setMode('pan'); 
            saveFloorPlan(); 
        }
        lucide.createIcons();
    }

    function addPinToMap(id) {
        if(!isEditMode) { Swal.fire('โปรดทราบ', 'กรุณากดปุ่มสีเหลือง "เข้าสู่โหมดแก้ไขแผนผัง" ก่อน', 'warning'); return; }
        const centerLeft = ((-panX + (mapOuter.clientWidth / 2)) / scale) / 2400 * 100;
        const centerTop = ((-panY + (mapOuter.clientHeight / 2)) / scale) / 1600 * 100;
        fetch('api/save_map_pin.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({ id: id, floor_id: CURRENT_FLOOR_ID, x: centerLeft, y: centerTop, action: 'save' }) })
        .then(res => res.json()).then(data => { if(data.status === 'success') location.reload(); });
    }

    document.querySelectorAll('.map-pin').forEach(pin => {
        pin.addEventListener('mousedown', function(e) {
            if(!isEditMode) return;
            e.stopPropagation(); 
            draggedPin = pin;
            isDraggingPin = false;
            pStartX = e.clientX; pStartY = e.clientY;
        });

        // ⭐️ เปิด Modal (แยกการคลิกกับการลากชัดเจน)
        pin.addEventListener('click', function(e) {
            if (isDraggingPin) return; 
            
            const id = this.getAttribute('data-id');
            if (isEditMode) {
                Swal.fire({
                    title: 'นำอุปกรณ์ออก?', text: "ดึงหมุดนี้กลับไปไว้ในกล่องหรือไม่?", icon: 'warning',
                    showCancelButton: true, confirmButtonText: 'นำออก', confirmButtonColor: '#ef4444'
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('api/save_map_pin.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({ id: id, action: 'remove' }) })
                        .then(res => res.json()).then(data => { if(data.status === 'success') location.reload(); });
                    }
                });
            } else {
                document.getElementById('modalDevName').innerText = this.getAttribute('data-name');
                document.getElementById('deviceIframe').src = 'device_detail.php?id=' + id + '&modal=1';
                new bootstrap.Modal(document.getElementById('deviceModal')).show();
            }
        });
    });

    document.addEventListener('mousemove', function(e) {
        if (draggedPin && isEditMode) {
            if (Math.abs(e.clientX - pStartX) > 3 || Math.abs(e.clientY - pStartY) > 3) {
                isDraggingPin = true;
            }
            const rect = mapContainer.getBoundingClientRect();
            let x = ((e.clientX - rect.left) / (2400 * scale)) * 100;
            let y = ((e.clientY - rect.top) / (1600 * scale)) * 100;
            if(x < 0) x = 0; if(x > 100) x = 100;
            if(y < 0) y = 0; if(y > 100) y = 100;
            draggedPin.style.left = x + '%';
            draggedPin.style.top = y + '%';
        }
    });

    document.addEventListener('mouseup', function(e) {
        if (draggedPin && isEditMode && isDraggingPin) {
            const id = draggedPin.getAttribute('data-id');
            const x = parseFloat(draggedPin.style.left);
            const y = parseFloat(draggedPin.style.top);
            fetch('api/save_map_pin.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({ id: id, floor_id: CURRENT_FLOOR_ID, x: x, y: y, action: 'save' }) });
        }
        setTimeout(() => { draggedPin = null; isDraggingPin = false; }, 50);
    });

    document.getElementById('deviceModal').addEventListener('hidden.bs.modal', function () {
        document.getElementById('deviceIframe').src = ''; 
    });


    // ==========================================
    // 🏢 5. ระบบจัดการชั้น และ Drag & Drop เรียงชั้น
    // ==========================================
    function editFloorName(id, oldName) {
        Swal.fire({
            title: 'แก้ไขชื่อชั้น', input: 'text', inputValue: oldName, showCancelButton: true, confirmButtonText: 'บันทึก'
        }).then((result) => {
            if (result.isConfirmed && result.value) {
                fetch('api/manage_floor.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({ action: 'edit', id: id, name: result.value }) })
                .then(res => res.json()).then(data => { if(data.status === 'success') location.reload(); });
            }
        });
    }

    let draggedTabItem = null;
    const tabs = document.querySelectorAll('.floor-tab-wrapper');
    
    tabs.forEach(tab => {
        tab.addEventListener('dragstart', function(e) { 
            draggedTabItem = this; 
            setTimeout(() => this.classList.add('dragging'), 0); 
        });
        tab.addEventListener('dragend', function() { 
            this.classList.remove('dragging'); draggedTabItem = null; 
        });
        tab.addEventListener('dragover', function(e) { 
            e.preventDefault(); this.style.borderLeft = '4px solid #3b82f6'; 
        });
        tab.addEventListener('dragleave', function() { 
            this.style.borderLeft = 'none'; 
        });
        tab.addEventListener('drop', function(e) {
            e.preventDefault();
            this.style.borderLeft = 'none';
            if (this !== draggedTabItem && draggedTabItem !== null) {
                let container = document.getElementById('floorTabsContainer');
                let allItems = Array.from(container.querySelectorAll('.floor-tab-wrapper'));
                let draggedIdx = allItems.indexOf(draggedTabItem);
                let targetIdx = allItems.indexOf(this);
                
                if(draggedIdx < targetIdx) this.after(draggedTabItem);
                else this.before(draggedTabItem);
                
                let newOrder = Array.from(container.querySelectorAll('.floor-tab-wrapper')).map(el => el.getAttribute('data-id'));
                fetch('api/reorder_floors_drag.php', {
                    method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({order: newOrder})
                });
            }
        });
    });

    function addFloor() {
        Swal.fire({ title: 'ชื่อชั้น/โซนใหม่', input: 'text', showCancelButton: true, confirmButtonText: 'สร้างเลย' })
        .then((result) => {
            if (result.isConfirmed && result.value) {
                fetch('api/manage_floor.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({ action: 'add', name: result.value }) })
                .then(res => res.json()).then(data => { if(data.status === 'success') window.location.href = '?floor=' + data.new_id; });
            }
        });
    }

    function deleteCurrentFloor() {
        Swal.fire({ title: 'ลบแผนผังชั้นนี้ถาวร?', text: "หมุดจะถูกนำกลับไปที่กล่อง", icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', confirmButtonText: 'ลบถาวร' })
        .then((result) => {
            if (result.isConfirmed) {
                fetch('api/manage_floor.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({ action: 'delete', id: CURRENT_FLOOR_ID }) })
                .then(res => res.json()).then(data => { if(data.status === 'success') window.location.href = 'map_view.php'; });
            }
        });
    }

    function filterUnplaced() {
        const term = document.getElementById('searchUnplaced').value.toLowerCase();
        document.querySelectorAll('.unplaced-item').forEach(item => {
            const name = item.getAttribute('data-name');
            const ip = item.getAttribute('data-ip');
            if (name.includes(term) || ip.includes(term)) { item.style.display = 'flex'; } 
            else { item.style.display = 'none'; }
        });
    }

    // 📡 6. Polling อัปเดตสถานะหมุดบนแผนที่ Real-time
    setInterval(() => {
        if(isEditMode) return; 
        fetch(`api/get_map_status.php?floor_id=${CURRENT_FLOOR_ID}`)
        .then(res => res.json())
        .then(data => {
            data.forEach(dev => {
                const pin = document.getElementById('pin-' + dev.id);
                if(pin) {
                    if(dev.status === 'Online') { 
                        pin.classList.remove('pin-offline', 'pin-pulse');
                        pin.classList.add('pin-online');
                    } else { 
                        pin.classList.remove('pin-online');
                        pin.classList.add('pin-offline', 'pin-pulse');
                    }
                }
            });
        });
    }, 3000); 

    // ตั้งค่าเริ่มต้นเมื่อเปิดหน้า
    document.addEventListener('DOMContentLoaded', () => { setMode('pan'); });

</script>
</body>
</html>