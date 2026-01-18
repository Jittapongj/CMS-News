<?php
include 'config.php';
include 'auth.php';

// ตรวจสอบสิทธิ์ - เฉพาะ admin เท่านั้น
requireAdmin();

$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>แดชบอร์ดจัดการข่าว - Admin</title>
    <link rel="stylesheet" href="assets/scss/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>
    <div class="header">
        <div class="header-left">
            <a href="news.php" class="back-btn">
                <i class="fa-solid fa-angle-left"></i>
            </a>
            <h2>แดชบอร์ดระบบจัดการข่าว</h2>
        </div>

        <div class="user-section">
            <div class="user-info">
                <div class="user-avatar">
                    <?= strtoupper(substr($currentUser['username'], 0, 2)) ?>
                </div>
                <span><?= htmlspecialchars($currentUser['username']) ?></span>
                <span class="badge" style="background: <?= $currentUser['role'] === 'admin' ? '#dc3545' : '#28a745' ?>; color: white; padding: 2px 8px; border-radius: 10px; font-size: 11px;">
                    <?= $currentUser['role'] === 'admin' ? 'ผู้ดูแล' : 'สมาชิก' ?>
                </span>
            </div>
            <button class="logout-btn" onclick="logout()">
                <i class="fas fa-sign-out-alt"></i>
                ออกจากระบบ
            </button>
        </div>
    </div>

    <div class="wrapper">
        <div class="filter-section">
            <!-- ซ้ายสุด: ส่วนค้นหา -->
            <div class="filter-group search-group">
                <div class="search-input-group">
                    <input type="text" id="search-input" placeholder="ค้นหาหัวข้อข่าว..." />
                    <button type="button" id="search-button"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>
            </div>

            <!-- ขวาสุด: ปุ่ม Filter และปุ่มเพิ่ม -->
            <div class="filter-controls">
                <div class="filter-dropdown">
                    <button type="button" class="filter-toggle-btn" id="filterToggle">
                        <i class="fa-solid fa-filter"></i>
                        ตัวกรอง
                        <i class="fa-solid fa-chevron-down"></i>
                    </button>

                    <div class="filter-panel" id="filterPanel">
                        <div class="filter-group">
                            <select id="filter-category">
                                <option value="">-- ทุกหมวดหมู่ --</option>
                                <option value="ทั่วไป">ทั่วไป</option>
                                <option value="ประกาศ">ประกาศ</option>
                                <option value="ข่าวกิจกรรม">ข่าวกิจกรรม</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <select id="filter-status">
                                <option value="">-- ทุกสถานะ --</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <select id="filter-views">
                                <option value="">-- เรียงตามวันที่ --</option>
                                <option value="most">ยอดวิวมากที่สุด</option>
                                <option value="least">ยอดวิวน้อยที่สุด</option>
                            </select>
                        </div>

                        <div class="filter-actions">
                            <button type="button" id="apply-filter" class="btn-apply">
                                <i class="fa-solid fa-check"></i> ใช้ฟิลเตอร์
                            </button>
                            <button type="button" id="clear-filter" class="btn-clear">
                                <i class="fa-solid fa-arrows-rotate"></i> ล้างฟิลเตอร์
                            </button>
                        </div>
                    </div>
                </div>

                <div class="add-box">
                    <button type="button" class="btn-add" onclick="window.location.href='add.php'">
                        <i class="fa-solid fa-plus"></i> เพิ่มข่าวใหม่
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="table-wrapper">
        <table id="news-table">
            <thead>
                <tr>
                    <th>ภาพ</th>
                    <th>หัวข้อ</th>
                    <th>หมวดหมู่</th>
                    <th>สถานะ</th>
                    <th>วันที่</th>
                    <th>ยอดวิว</th>
                    <th>ปักหมุด</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
        <div id="pagination" class="pagination"></div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/main.js"></script>

    <script>
        // ฟังก์ชัน logout
        function logout() {
            if (confirm('คุณต้องการออกจากระบบหรือไม่?')) {
                $.ajax({
                    url: 'api/logout.php',
                    type: 'POST',
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            alert('ออกจากระบบเรียบร้อยแล้ว');
                            window.location.href = 'news.php'; // กลับไปหน้า news.php
                        } else {
                            alert('เกิดข้อผิดพลาด: ' + response.message);
                        }
                    },
                    error: function() {
                        alert('เกิดข้อผิดพลาดในการออกจากระบบ');
                    }
                });
            }
        }
    </script>
</body>

</html>