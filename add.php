<?php include 'config.php'; ?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>เพิ่มข่าวใหม่</title>
    <link rel="stylesheet" href="assets/scss/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- TinyMCE -->
    <!-- <script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script> -->
</head>

<body>
    <div class="header">
        <a href="index.php" class="back-btn">
            <i class="fa-solid fa-angle-left"></i>
        </a>
        <h2>เพิ่มข่าวประชาสัมพันธ์</h2>
    </div>

    <form id="addForm" enctype="multipart/form-data">
        <label>หัวข้อข่าว *</label>
        <input type="text" name="title" required>

        <label>เนื้อหา *</label>
        <textarea name="content" rows="5" required></textarea>

        <label>หมวดหมู่ *</label>
        <select name="category" required>
            <option value="">-- เลือกหมวดหมู่ --</option>
            <option value="ทั่วไป">ทั่วไป</option>
            <option value="ประกาศ">ประกาศ</option>
            <option value="ข่าวกิจกรรม">ข่าวกิจกรรม</option>
        </select>

        <label>ภาพประกอบ (jpg/png, ≤ 2MB)</label>
        <input type="file" name="image" id="image" accept="image/jpeg,image/png">
        <br>
        <img id="preview" src="assets/images/placeholder.png" class="thumbnail" style="display: none;" />

        <br>
        <label for="statusToggle">สถานะข่าว *</label>
        <label class="switch">
            <input type="checkbox" name="status" id="statusToggle" checked>
            <span class="slider"></span>
        </label>
        <span id="statusText"></span>
        <br>
        <label for="pinToggle">ปักหมุดข่าว</label>
        <label class="switch">
            <input type="checkbox" name="pin" id="pinToggle" value="1">
            <span class="slider"></span>
        </label>
        <br>
        <button type="submit">บันทึกข่าว</button>
    </form>
</body>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    // ตรวจสอบภาพ
    $('#image').on('change', function() {
        const file = this.files[0];
        if (file) {
            if (!['image/jpeg', 'image/png'].includes(file.type)) {
                alert("เฉพาะไฟล์ jpg และ png เท่านั้น");
                this.value = '';
                $('#preview').hide();
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                alert("ขนาดภาพต้องไม่เกิน 2MB");
                this.value = '';
                $('#preview').hide();
                return;
            }
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#preview').attr('src', e.target.result).show();
            };
            reader.readAsDataURL(file);
        } else {
            $('#preview').hide();
        }
    });

    // ตรวจสอบ PDF
    $('#pdf').on('change', function() {
        const file = this.files[0];
        if (file) {
            if (file.type !== 'application/pdf') {
                alert("อนุญาตเฉพาะไฟล์ PDF เท่านั้น");
                this.value = '';
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                alert("ขนาด PDF ต้องไม่เกิน 5MB");
                this.value = '';
                return;
            }
        }
    });

    // toggle สถานะ
    $('#statusToggle').on('change', function() {
        $('#statusText').text(this.checked ? 'Active' : 'Inactive');
    });

    // ส่งข้อมูลด้วย AJAX
    $('#addForm').on('submit', function(e) {
        e.preventDefault();
        const form = new FormData(this);
        form.set('status', $('#statusToggle').is(':checked') ? 'active' : 'inactive');

        $.ajax({
            url: 'api/create.php',
            method: 'POST',
            data: form,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(data) {
                if (data.success) {
                    alert("เพิ่มข่าวสำเร็จ");
                    window.location.href = 'index.php';
                } else {
                    alert("เกิดข้อผิดพลาด: " + data.message);
                }
            },
            error: function(xhr, status, err) {
                alert("เกิดข้อผิดพลาด: " + err);
            }
        });
    });
</script>

</html>