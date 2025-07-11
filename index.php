<?php include 'config.php'; ?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>จัดการข่าวประชาสัมพันธ์</title>
    <link rel="stylesheet" href="assets/scss/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>
    <div class="header">
        <a href="news.php" class="back-btn">
            <i class="fa-solid fa-angle-left"></i>
        </a>
        <h2>แดชบอร์ดระบบจัดการข่าว</h2>
    </div>

    <div class="wrapper">
        <div class="filter-bar">
            <label>กรองหมวดหมู่:
                <select id="filter-category">
                    <option value="">-- ทุกหมวดหมู่ --</option>
                    <option value="ทั่วไป">ทั่วไป</option>
                    <option value="ประกาศ">ประกาศ</option>
                    <option value="ข่าวกิจกรรม">ข่าวกิจกรรม</option>
                </select>
            </label>

            <label>กรองสถานะ:
                <select id="filter-status">
                    <option value="">-- ทุกสถานะ --</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </label>

            <label>ค้นหาข่าว:
                <input type="text" id="search-input" placeholder="ค้นหาหัวข้อข่าว..." />
                <button type="button" id="search-button"><i class="fa-solid fa-magnifying-glass"></i></button>
                <button type="button" id="clear-button"><i class="fa-solid fa-arrows-rotate"></i></button>
            </label>

        </div>
        <div class="add-box">
            <button type="button" class="btn-add" onclick="window.location.href='add.php'"><i class="fa-solid fa-plus"> เพิ่มข่าวใหม่</i></button>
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
                    <th>ปักหมุด</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>


    <!-- <div id="news-modal" class="modal" style="display:none;">
        <div class="modal-content">
            <span class="close"><i class="fa-solid fa-xmark"></i></span>
            <div id="modal-body">
                AJAX load เนื้อหา view.php มาตรงนี้
            </div>
        </div>
    </div> -->


    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>

</html>