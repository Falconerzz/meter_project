<?php
session_start();
// ⭐️ เช็คสิทธิ์: ถ้าไม่ได้ล็อกอิน หรือ "ไม่ใช่ Admin" ให้เด้งกลับไปหน้า Dashboard ทันที
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin'){ 
    header("Location: dashboard.php"); 
    exit; 
}
require 'db.php';

// ดึงข้อมูลผู้ใช้งานทั้งหมด
$sql = "SELECT id, username, role, profile_pic FROM users ORDER BY id ASC";
$users = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>User Management | BMS Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <style> 
        body { font-family: 'Kanit', sans-serif; background-color: #f8fafc; color: #1e293b; } 
        
        /* ⭐️ สไตล์สำหรับไฮไลท์คำค้นหา */
        .highlight {
            background-color: #fef08a; /* สีเหลืองอ่อน */
            color: #854d0e; /* สีน้ำตาลเข้ม */
            font-weight: 700;
            padding: 0.1rem 0.2rem;
            border-radius: 0.25rem;
            box-shadow: 0 1px 2px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .table-custom { background: #fff; border-radius: 1rem; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
        .table-custom th { background-color: #f8fafc; color: #475569; font-weight: 600; text-transform: uppercase; font-size: 0.85rem; letter-spacing: 0.5px; border-bottom: 2px solid #e2e8f0; padding: 1rem; }
        .table-custom td { vertical-align: middle; color: #334155; border-bottom: 1px solid #f1f5f9; padding: 1rem; }
        .table-custom tbody tr:hover { background-color: #f8fafc; }
        
        .role-badge { padding: 0.4rem 1rem; border-radius: 50rem; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; display: inline-flex; align-items: center; gap: 0.4rem; }
        .role-admin { background-color: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
        .role-operator { background-color: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
        .role-viewer { background-color: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

        .btn-action { border: none; font-weight: 600; transition: all 0.2s; display: inline-flex; align-items: center; justify-content: center; padding: 0.5rem; border-radius: 0.5rem; }
        .btn-edit { background-color: #eff6ff; color: #2563eb; } .btn-edit:hover { background-color: #3b82f6; color: white; transform: translateY(-2px); }
        .btn-delete { background-color: #fef2f2; color: #ef4444; } .btn-delete:hover { background-color: #ef4444; color: white; transform: translateY(-2px); }

        /* กล่องค้นหา */
        .search-box:focus-within { box-shadow: 0 0 0 0.25rem rgba(59, 130, 246, 0.25); border-color: #3b82f6 !important; }
    </style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div class="main-content p-4">
    <div class="container-fluid">
        
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
            <div>
                <h3 class="fw-bold mb-1"><i data-lucide="users" class="w-6 h-6 inline-block me-2 text-primary"></i> จัดการสิทธิ์ผู้ใช้งาน</h3>
                <p class="text-muted small mb-0">เพิ่ม ลบ และกำหนดสิทธิ์ (Role-Based Access Control) สำหรับเข้าถึงระบบ</p>
            </div>
            <button onclick="openModal('add')" class="btn btn-primary rounded-pill px-4 py-2 shadow-sm d-flex align-items-center gap-2 fw-semibold" style="transition: all 0.3s; hover:transform:translateY(-2px);">
                <i data-lucide="user-plus" class="w-4 h-4"></i> เพิ่มผู้ใช้งานใหม่
            </button>
        </div>

        <div class="bg-white p-3 rounded-4 shadow-sm mb-4 border border-slate-200 d-flex flex-column flex-md-row gap-3 justify-content-between align-items-md-center">
            
            <div class="d-flex align-items-center gap-2">
                <span class="fw-bold text-slate-400 small text-uppercase tracking-wider me-2 d-none d-md-inline">
                    <i data-lucide="filter" class="w-4 h-4 inline-block me-1"></i> ระดับสิทธิ์ :
                </span>
                <select id="roleFilter" class="form-select border-slate-200 text-slate-700 fw-medium rounded-3 shadow-sm" style="width: 160px; height: 42px;" onchange="filterUsers()">
                    <option value="all">แสดงทั้งหมด</option>
                    <option value="Admin">👑 Admin</option>
                    <option value="Operator">👨‍🔧 Operator</option>
                    <option value="Viewer">👁️ Viewer</option>
                </select>
            </div>
            
            <div class="input-group search-box shadow-sm rounded-3 overflow-hidden border border-slate-200 transition-all" style="max-width: 400px;">
                <span class="input-group-text bg-white border-0"><i data-lucide="search" class="w-5 h-5 text-primary"></i></span>
                <input type="text" id="searchInput" class="form-control border-0 fw-medium text-slate-700 placeholder-slate-400" style="height: 42px; box-shadow: none;" placeholder="ค้นหาชื่อผู้ใช้งานเพื่อไฮไลท์..." onkeyup="filterUsers()">
            </div>
        </div>

        <div class="table-custom">
            <div class="table-responsive">
                <table class="table mb-0" id="usersTable">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 80px;">ID</th>
                            <th>บัญชีผู้ใช้งาน (Username)</th>
                            <th>ระดับสิทธิ์ (Role)</th>
                            <th class="text-center" style="width: 150px;">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody id="userGrid">
                        <?php if($users->num_rows > 0): ?>
                            <?php while($u = $users->fetch_assoc()): 
                                $badge_class = 'role-viewer';
                                $icon = 'eye';
                                if($u['role'] === 'Admin') { $badge_class = 'role-admin'; $icon = 'shield-check'; }
                                else if($u['role'] === 'Operator') { $badge_class = 'role-operator'; $icon = 'wrench'; }

                                $pic = !empty($u['profile_pic']) ? 'assets/uploads/'.$u['profile_pic'] : 'https://ui-avatars.com/api/?name='.$u['username'].'&background=3b82f6&color=fff';
                            ?>
                            <tr class="user-row" data-username="<?= htmlspecialchars(strtolower($u['username'])) ?>" data-role="<?= $u['role'] ?>">
                                <td class="text-center text-muted fw-medium">#<?= $u['id'] ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?= $pic ?>" alt="Profile" class="rounded-circle shadow-sm" style="width: 40px; height: 40px; object-fit: cover;">
                                        <span class="fw-bold text-dark fs-6 searchable-username" data-original="<?= htmlspecialchars($u['username']) ?>">
                                            <?= htmlspecialchars($u['username']) ?>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <span class="role-badge <?= $badge_class ?>">
                                        <i data-lucide="<?= $icon ?>" class="w-3 h-3"></i> <?= $u['role'] ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-2">
                                        <button onclick="openModal('edit', <?= $u['id'] ?>, '<?= htmlspecialchars($u['username']) ?>', '<?= $u['role'] ?>')" class="btn-action btn-edit shadow-sm" title="แก้ไขสิทธิ์/รหัสผ่าน">
                                            <i data-lucide="edit" class="w-4 h-4"></i>
                                        </button>
                                        
                                        <?php if($_SESSION['user_id'] != $u['id']): ?>
                                        <button onclick="deleteUser(<?= $u['id'] ?>, '<?= htmlspecialchars($u['username']) ?>')" class="btn-action btn-delete shadow-sm" title="ลบบัญชีนี้">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                        <?php else: ?>
                                        <button class="btn-action" style="background: #f1f5f9; color:#cbd5e1; cursor:not-allowed;" title="ไม่สามารถลบตัวเองได้">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr id="defaultEmpty"><td colspan="4" class="text-center py-4">ไม่พบข้อมูลผู้ใช้งาน</td></tr>
                        <?php endif; ?>
                        
                        <tr id="emptyState" style="display: none;">
                            <td colspan="4" class="text-center py-5 text-muted">
                                <i data-lucide="search-x" class="w-12 h-12 mb-3 text-slate-300 mx-auto"></i>
                                <h5 class="fw-bold text-slate-500">ไม่พบผู้ใช้งานที่ตรงกับคำค้นหา</h5>
                                <p class="small text-slate-400 mb-0">ลองเปลี่ยนคำค้นหา หรือเปลี่ยนตัวกรองระดับสิทธิ์</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 shadow-lg">
      <div class="modal-header border-bottom-0 pb-0 pt-4 px-4">
        <h5 class="modal-title fw-bold" id="modalTitle"><i data-lucide="user" class="w-5 h-5 inline-block me-2 text-primary"></i> <span id="modalTitleText">เพิ่มผู้ใช้งาน</span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <form id="userForm">
            <input type="hidden" id="userId" name="id" value="0">
            
            <div class="mb-3">
                <label class="form-label fw-bold text-slate-700">ชื่อผู้ใช้งาน (Username)</label>
                <input type="text" id="username" name="username" class="form-control rounded-3" required placeholder="ภาษาอังกฤษหรือตัวเลข">
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold text-slate-700">รหัสผ่าน (Password)</label>
                <input type="password" id="password" name="password" class="form-control rounded-3" placeholder="ตั้งรหัสผ่าน">
                <div id="passwordHelp" class="form-text text-muted small mt-1" style="display:none;">*ปล่อยว่างไว้หากไม่ต้องการเปลี่ยนรหัสผ่าน</div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-bold text-slate-700">ระดับสิทธิ์ (Role)</label>
                <select id="role" name="role" class="form-select rounded-3 fw-medium">
                    <option value="Viewer">👁️ Viewer (ดูข้อมูลได้อย่างเดียว)</option>
                    <option value="Operator">👨‍🔧 Operator (จัดการอุปกรณ์ได้ แต่ตั้งค่าระบบไม่ได้)</option>
                    <option value="Admin">👑 Admin (ผู้ดูแลระบบ ควบคุมได้ทุกอย่าง)</option>
                </select>
            </div>

            <div class="text-end">
                <button type="button" class="btn btn-light rounded-pill px-4 fw-bold me-2" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm"><i data-lucide="save" class="w-4 h-4 inline-block me-1"></i> บันทึกข้อมูล</button>
            </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
    lucide.createIcons();
    const userModal = new bootstrap.Modal(document.getElementById('userModal'));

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

    // 🔍 ⭐️ ฟังก์ชันค้นหาและกรองผู้ใช้
    function filterUsers() {
        const searchTerm = document.getElementById('searchInput').value.toLowerCase();
        const originalTerm = document.getElementById('searchInput').value;
        const roleFilter = document.getElementById('roleFilter').value;
        
        const rows = document.querySelectorAll('.user-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const username = row.getAttribute('data-username');
            const role = row.getAttribute('data-role');
            const usernameEl = row.querySelector('.searchable-username');

            // 1. Reset Highlight กลับเป็นออริจินัลก่อนเสมอ
            if(usernameEl) usernameEl.innerHTML = usernameEl.getAttribute('data-original');

            // 2. เช็คเงื่อนไขว่าตรงไหม
            const matchSearch = username.includes(searchTerm);
            const matchRole = (roleFilter === 'all' || role === roleFilter);

            // 3. แสดง/ซ่อน แถวตาราง
            if (matchSearch && matchRole) {
                row.style.display = '';
                visibleCount++;
                
                // 4. ถ้ามีคำค้นหา ให้ทำการ Highlight
                if (searchTerm.trim() !== '') {
                    applyHighlight(usernameEl, originalTerm);
                }
            } else {
                row.style.display = 'none';
            }
        });

        // จัดการหน้าจอเวลาหาไม่เจอ
        document.getElementById('emptyState').style.display = visibleCount === 0 ? '' : 'none';
        
        // ซ่อนบรรทัด "ไม่พบข้อมูลเริ่มต้น" ถ้ามีการค้นหา
        const defaultEmpty = document.getElementById('defaultEmpty');
        if (defaultEmpty) defaultEmpty.style.display = 'none';
    }


    // เปิด Modal
    function openModal(mode, id = 0, username = '', role = 'Viewer') {
        document.getElementById('userId').value = id;
        document.getElementById('username').value = username;
        document.getElementById('role').value = role;
        document.getElementById('password').value = '';

        if(mode === 'add') {
            document.getElementById('modalTitleText').innerText = 'เพิ่มผู้ใช้งานใหม่';
            document.getElementById('password').required = true;
            document.getElementById('passwordHelp').style.display = 'none';
        } else {
            document.getElementById('modalTitleText').innerText = 'แก้ไขผู้ใช้งาน';
            document.getElementById('password').required = false; 
            document.getElementById('passwordHelp').style.display = 'block';
        }
        
        userModal.show();
    }

    // บันทึกข้อมูล
    document.getElementById('userForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        fetch('api/save_user.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {
                Swal.fire({ title: 'สำเร็จ!', text: 'บันทึกข้อมูลผู้ใช้เรียบร้อยแล้ว', icon: 'success', timer: 1500, showConfirmButton: false })
                .then(() => location.reload());
            } else {
                Swal.fire('ข้อผิดพลาด', data.message, 'error');
            }
        });
    });

    // ลบผู้ใช้
    function deleteUser(id, username) {
        Swal.fire({
            title: 'ยืนยันการลบบัญชี?',
            html: `คุณกำลังจะลบบัญชี <b>${username}</b> ออกจากระบบ<br><span style="color:#ef4444; font-size:0.9em;">(ไม่สามารถกู้คืนได้)</span>`,
            icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', cancelButtonColor: '#94a3b8', confirmButtonText: 'ลบบัญชี', cancelButtonText: 'ยกเลิก'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('api/delete_user.php', { 
                    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: id }) 
                })
                .then(res => res.json())
                .then(data => {
                    if(data.status === 'success') location.reload();
                    else Swal.fire('ผิดพลาด', data.message, 'error');
                });
            }
        });
    }
</script>
</body>
</html>