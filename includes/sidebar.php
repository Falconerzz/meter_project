<?php
// ตรวจสอบชื่อไฟล์ปัจจุบันเพื่อทำแถบสีไฮไลท์เมนูที่กำลังเปิดอยู่
$current_page = basename($_SERVER['PHP_SELF']);

// ดึงข้อมูลผู้ใช้มาแสดง (ถ้ามี Session)
$username_display = isset($_SESSION['username']) ? $_SESSION['username'] : 'User';
$role_display = isset($_SESSION['role']) ? $_SESSION['role'] : 'Viewer';

// รูปโปรไฟล์ (ถ้าไม่มีรูปให้สร้างรูปเริ่มต้นจากตัวอักษรชื่อ)
$profile_pic_display = isset($_SESSION['profile_pic']) && !empty($_SESSION['profile_pic']) 
    ? 'assets/uploads/'.$_SESSION['profile_pic'] 
    : 'https://ui-avatars.com/api/?name='.$username_display.'&background=3b82f6&color=fff';

// กำหนดสีของสถานะตาม Role ให้ดูสวยงาม
if ($role_display == 'Admin') {
    $role_color = '#10b981'; // สีเขียว
} elseif ($role_display == 'Operator') {
    $role_color = '#f59e0b'; // สีส้ม
} else {
    $role_color = '#64748b'; // สีเทา
}
?>

<style>
    :root {
        --sidebar-width: 280px;
        --sidebar-bg: #0f172a; /* พื้นหลังสีน้ำเงินเข้ม (Slate 900) */
        --sidebar-hover: #1e293b; /* สีเวลาเอาเมาส์ชี้ */
        --sidebar-text: #94a3b8; /* สีตัวอักษรปกติ */
        --sidebar-active-text: #3b82f6; /* สีตัวอักษรเมนูที่กำลังเปิดอยู่ */
    }

    .sidebar {
        width: var(--sidebar-width);
        height: 100vh;
        position: fixed;
        top: 0;
        left: 0;
        background-color: var(--sidebar-bg);
        color: var(--sidebar-text);
        z-index: 1000;
        display: flex;
        flex-direction: column;
        box-shadow: 4px 0 15px rgba(0,0,0,0.05);
        transition: transform 0.3s ease-in-out;
    }

    .sidebar-brand {
        padding: 1.5rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        text-decoration: none;
    }

    .sidebar-menu {
        flex-grow: 1;
        overflow-y: auto;
        padding: 1.5rem 0;
    }

    /* ตกแต่ง Scrollbar ของเมนูให้ดูคลีน */
    .sidebar-menu::-webkit-scrollbar { 
        width: 4px; 
    }
    
    .sidebar-menu::-webkit-scrollbar-track { 
        background: transparent; 
    }
    
    .sidebar-menu::-webkit-scrollbar-thumb { 
        background: #334155; 
        border-radius: 10px; 
    }

    .menu-header {
        padding: 0.5rem 1.5rem;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        color: #475569;
        margin-top: 1rem;
    }
    
    .menu-header:first-child { 
        margin-top: 0; 
    }

    .menu-item {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        padding: 0.85rem 1.5rem;
        color: var(--sidebar-text);
        text-decoration: none;
        font-weight: 500;
        transition: all 0.2s;
        border-left: 4px solid transparent;
    }

    .menu-item:hover {
        background-color: var(--sidebar-hover);
        color: #f8fafc;
    }

    /* สไตล์สำหรับเมนูที่กำลังถูกเปิดใช้งาน (Active) */
    .menu-item.active {
        background-color: rgba(59, 130, 246, 0.1);
        color: var(--sidebar-active-text);
        border-left-color: var(--sidebar-active-text);
    }

    .sidebar-footer {
        padding: 1.25rem 1.5rem;
        border-top: 1px solid rgba(255, 255, 255, 0.05);
        background-color: rgba(0, 0, 0, 0.2);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    /* เว้นระยะหน้าหลักเพื่อไม่ให้เมนูทับเนื้อหา */
    .main-content {
        margin-left: var(--sidebar-width);
        min-height: 100vh;
        transition: margin-left 0.3s;
    }

    /* Responsive ปรับหน้าจอสำหรับมือถือ */
    @media (max-width: 991px) {
        .sidebar { 
            transform: translateX(-100%); 
        }
        .main-content { 
            margin-left: 0; 
        }
        .sidebar.show { 
            transform: translateX(0); 
        } 
    }
</style>

<aside class="sidebar">
    <a href="dashboard.php" class="sidebar-brand">
        <div class="bg-gradient-to-br from-blue-500 to-indigo-600 p-2 rounded-lg shadow-lg">
            <i data-lucide="zap" class="text-white w-6 h-6" style="color: #fff;"></i>
        </div>
        <div>
            <h5 class="mb-0 fw-bold text-white tracking-tight" style="font-style: italic;">
                PowerPulse <span style="color: #3b82f6; font-weight: 300;">Pro</span>
            </h5>
            <small style="color: #64748b; font-size: 0.7rem; letter-spacing: 1px;">BMS SYSTEM</small>
        </div>
    </a>

    <nav class="sidebar-menu">
        
        <div class="menu-header">Overview</div>
        <a href="dashboard.php" class="menu-item <?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">
            <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
            <span>ภาพรวมระบบ (Dashboard)</span>
        </a>

        <div class="menu-header">Device Management</div>
        <a href="devices.php" class="menu-item <?= ($current_page == 'devices.php' || $current_page == 'device_detail.php' || $current_page == 'device_edit.php') ? 'active' : '' ?>">
            <i data-lucide="server" class="w-5 h-5"></i>
            <span>รายการอุปกรณ์ทั้งหมด</span>
        </a>

        <a href="map_view.php" class="menu-item <?= ($current_page == 'map_view.php') ? 'active' : '' ?>">
            <i data-lucide="map" class="w-5 h-5"></i>
            <span>แผนผังอาคาร (Map View)</span>
        </a>
        
        <?php if($role_display == 'Admin' || $role_display == 'Operator'): ?>
            <a href="device_add.php" class="menu-item <?= ($current_page == 'device_add.php') ? 'active' : '' ?>">
                <i data-lucide="plus-circle" class="w-5 h-5"></i>
                <span>เพิ่มอุปกรณ์ใหม่</span>
            </a>
        <?php endif; ?>

        <div class="menu-header">Monitoring & Analytics</div>
        
        <a href="analytics.php" class="menu-item <?= ($current_page == 'analytics.php') ? 'active' : '' ?>">
            <i data-lucide="bar-chart-2" class="w-5 h-5"></i>
            <span>กราฟวิเคราะห์ข้อมูล (Analytics)</span>
        </a>
        
        <a href="logs.php" class="menu-item <?= ($current_page == 'logs.php') ? 'active' : '' ?>">
            <i data-lucide="clipboard-list" class="w-5 h-5"></i>
            <span>ประวัติระบบ (System Logs)</span>
        </a>

        <?php if($role_display == 'Admin'): ?>
            <div class="menu-header">Administration</div>
            
            <a href="users.php" class="menu-item <?= ($current_page == 'users.php') ? 'active' : '' ?>">
                <i data-lucide="users" class="w-5 h-5"></i>
                <span>จัดการผู้ใช้งาน (Users)</span>
            </a>

            <a href="account_settings.php" class="menu-item <?= ($current_page == 'account_settings.php') ? 'active' : '' ?>">
                <i data-lucide="settings" class="w-5 h-5"></i>
                <span>ตั้งค่าระบบ & บัญชี</span>
            </a>
        <?php endif; ?>

    </nav>

    <div class="sidebar-footer">
        <div class="d-flex align-items-center gap-3">
            <img src="<?= $profile_pic_display ?>" alt="Profile" class="rounded-circle" style="width: 40px; height: 40px; object-fit: cover; border: 2px solid #334155;">
            <div>
                <div class="text-white fw-bold" style="font-size: 0.9rem;">
                    <?= htmlspecialchars($username_display) ?>
                </div>
                <div style="font-size: 0.75rem; color: <?= $role_color ?>;">
                    <span class="status-dot" style="display:inline-block; width:8px; height:8px; border-radius:50%; margin-right:3px; background-color: <?= $role_color ?>; box-shadow: 0 0 5px <?= $role_color ?>;"></span> 
                    <?= htmlspecialchars($role_display) ?>
                </div>
            </div>
        </div>
        <a href="logout.php" class="text-danger p-2 rounded-3" title="ออกจากระบบ" style="transition: background 0.2s;" onmouseover="this.style.backgroundColor='rgba(239, 68, 68, 0.1)'" onmouseout="this.style.backgroundColor='transparent'">
            <i data-lucide="log-out" class="w-5 h-5"></i>
        </a>
    </div>
</aside>

<script>
    // สั่งให้โหลดไอคอนจาก Lucide ให้แสดงผลสมบูรณ์
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
</script>