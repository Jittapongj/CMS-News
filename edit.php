<?php
include 'config.php';
if (!isset($_GET['id'])) {
    die("ไม่พบรหัสข่าว");
}
$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM news WHERE id = ?");
$stmt->execute([$id]);
$news = $stmt->fetch();
if (!$news) {
    die("ไม่พบข่าวนี้");
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>แก้ไขข่าว</title>
    <link rel="stylesheet" href="assets/scss/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- TinyMCE -->
    <script src="https://cdn.tiny.cloud/1/zxfixuuzxq6zym9k9v7qedt0qoakt4lkukku2yvgkciuvjlx/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
</head>

<body>
    <div class="header">
        <a href="index.php" class="back-btn"><i class="fa-solid fa-angle-left"></i></a>
        <h2>แก้ไขข่าว</h2>
    </div>

    <form id="editForm" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= $news['id'] ?>" />

        <label>หัวข้อข่าว *</label>
        <input type="text" name="title" value="<?= htmlspecialchars($news['title']) ?>" required />

        <label>เนื้อหา *</label>
        <textarea id="content" name="content" rows="5"><?= htmlspecialchars($news['content']) ?></textarea>

        <label>หมวดหมู่ *</label>
        <select name="category" required>
            <option value="ทั่วไป" <?= $news['category'] === 'ทั่วไป' ? 'selected' : '' ?>>ทั่วไป</option>
            <option value="ประกาศ" <?= $news['category'] === 'ประกาศ' ? 'selected' : '' ?>>ประกาศ</option>
            <option value="ข่าวกิจกรรม" <?= $news['category'] === 'ข่าวกิจกรรม' ? 'selected' : '' ?>>ข่าวกิจกรรม</option>
        </select>

        <label>ภาพประกอบ (jpg/png, ≤ 2MB)</label>
        <input type="file" name="image" id="image" accept="image/jpeg,image/png" />
        <br />

        <?php if ($news['image']): ?>
            <img id="preview" src="<?= $news['image'] ?? 'assets/images/placeholder.png' ?>" class="thumbnail" />
        <?php else: ?>
            <span>** ไม่มีภาพ **</span>
        <?php endif; ?>

        <label for="statusToggle">สถานะ *</label>
        <label class="switch">
            <input type="checkbox" name="status" id="statusToggle" <?= $news['status'] === 'active' ? 'checked' : '' ?> />
            <span class="slider"></span>
        </label>
        <span id="statusText"><?= $news['status'] === 'active' ? 'Active' : 'Inactive' ?></span>

        <br />

        <label for="pinToggle">ปักหมุด</label>
        <label class="switch">
            <input type="checkbox" name="pin" id="pinToggle" value="1" <?= $news['pin'] == 1 ? 'checked' : '' ?>>
            <span class="slider"></span>
        </label>

        <br>
        <button type="submit">อัปเดตข่าว</button>
    </form>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        let tinymceReady = false;

        $(document).ready(function() {
            console.log('Edit page document ready');

            // เริ่มต้น TinyMCE
            tinymce.init({
                selector: '#content',
                plugins: 'advlist autolink lists link image charmap preview anchor searchreplace visualblocks code fullscreen insertdatetime media table paste help wordcount',
                toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | image link | code | help',
                height: 300,
                menubar: false,
                branding: false,
                content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:14px }',

                // การตั้งค่าสำหรับการอัปโหลดรูปภาพ
                images_upload_handler: function(blobInfo, progress, failure) {
                    return new Promise(function(resolve, reject) {
                        var xhr = new XMLHttpRequest();
                        xhr.withCredentials = false;
                        xhr.open('POST', 'api/upload_image.php');

                        xhr.upload.onprogress = function(e) {
                            progress(e.loaded / e.total * 100);
                        };

                        xhr.onload = function() {
                            if (xhr.status === 403) {
                                reject({
                                    message: 'HTTP Error: ' + xhr.status,
                                    remove: true
                                });
                                return;
                            }

                            if (xhr.status < 200 || xhr.status >= 300) {
                                reject('HTTP Error: ' + xhr.status);
                                return;
                            }

                            var json = JSON.parse(xhr.responseText);

                            if (json.error) {
                                reject(json.error);
                                return;
                            }

                            if (!json || typeof json.location != 'string') {
                                reject('Invalid JSON: ' + xhr.responseText);
                                return;
                            }

                            resolve(json.location);
                        };

                        xhr.onerror = function() {
                            reject('Image upload failed due to a XHR Transport error. Code: ' + xhr.status);
                        };

                        var formData = new FormData();
                        formData.append('file', blobInfo.blob(), blobInfo.filename());
                        xhr.send(formData);
                    });
                },

                // อนุญาตให้แทรกรูปภาพได้
                paste_data_images: true,
                automatic_uploads: true,
                file_picker_types: 'image',
                images_upload_url: 'api/upload_image.php',
                images_upload_base_path: '',

                // การตั้งค่าเพิ่มเติม
                relative_urls: false,
                remove_script_host: false,
                convert_urls: true,

                setup: function(editor) {
                    editor.on('init', function() {
                        console.log('TinyMCE initialized successfully');
                        tinymceReady = true;
                    });

                    editor.on('ImageUploadError', function(e) {
                        console.error('Image upload error:', e);
                        alert('เกิดข้อผิดพลาดในการอัปโหลดรูปภาพ: ' + e.message);
                    });
                }
            });

            // ตรวจสอบภาพ
            $('#image').on('change', function() {
                const file = this.files[0];
                if (file) {
                    const allowedTypes = ['image/jpeg', 'image/png'];
                    if (!allowedTypes.includes(file.type)) {
                        alert('อนุญาตเฉพาะไฟล์ JPG หรือ PNG เท่านั้น');
                        this.value = '';
                        return;
                    }
                    if (file.size > 2 * 1024 * 1024) {
                        alert('ขนาดไฟล์ต้องไม่เกิน 2MB');
                        this.value = '';
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = function(e) {
                        $('#preview').attr('src', e.target.result).show();
                    };
                    reader.readAsDataURL(file);
                }
            });

            // toggle สถานะ
            $('#statusToggle').on('change', function() {
                $('#statusText').text(this.checked ? 'Active' : 'Inactive');
            });

            // ส่งข้อมูลด้วย AJAX
            $('#editForm').on('submit', function(e) {
                console.log('Edit form submit event triggered');
                e.preventDefault();
                e.stopPropagation();

                // ตรวจสอบว่า TinyMCE พร้อมหรือไม่
                if (!tinymceReady || !tinymce.get('content')) {
                    alert('กรุณารอสักครู่ให้ระบบโหลดเสร็จ');
                    return false;
                }

                // ดึงข้อมูลจาก TinyMCE
                const contentValue = tinymce.get('content').getContent();

                // ตรวจสอบข้อมูลก่อนส่ง
                const titleValue = $('input[name="title"]').val().trim();
                const categoryValue = $('select[name="category"]').val();

                console.log('Edit validation check:');
                console.log('Title:', titleValue);
                console.log('Content:', contentValue);
                console.log('Category:', categoryValue);

                if (!titleValue) {
                    alert('กรุณากรอกหัวข้อข่าว');
                    return false;
                }

                if (!contentValue || contentValue.trim() === '' || contentValue === '<p><br></p>' || contentValue === '<p></p>') {
                    alert('กรุณากรอกเนื้อหาข่าว');
                    return false;
                }

                if (!categoryValue) {
                    alert('กรุณาเลือกหมวดหมู่');
                    return false;
                }

                // ป้องกันการ submit ซ้ำ
                if ($(this).data('submitting')) {
                    return false;
                }
                $(this).data('submitting', true);

                const form = new FormData();

                // เพิ่มข้อมูลทีละ field
                form.append('id', $('input[name="id"]').val());
                form.append('title', titleValue);
                form.append('content', contentValue);
                form.append('category', categoryValue);

                // ตรวจสอบขนาดไฟล์ (ถ้ามี)
                const file = this.image.files[0];
                if (file) {
                    if (file.size > 2 * 1024 * 1024) {
                        alert("ไฟล์ภาพต้องไม่เกิน 2MB");
                        $(this).data('submitting', false);
                        return false;
                    }
                    form.append('image', file);
                }

                // ดึงสถานะ toggle
                const status = $('#statusToggle').is(':checked') ? 'active' : 'inactive';
                const pin = $('#pinToggle').is(':checked') ? '1' : '0';

                form.append('status', status);
                form.append('pin', pin);

                console.log('Sending edit data...');
                console.log('Status:', status);
                console.log('Pin:', pin);

                // แสดง loading
                const $submitBtn = $('button[type="submit"]');
                $submitBtn.prop('disabled', true).text('กำลังอัปเดต...');

                $.ajax({
                    url: 'api/update.php',
                    type: 'POST',
                    data: form,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    timeout: 30000,
                    success: function(data) {
                        console.log('Update Response:', data);
                        if (data.success) {
                            alert('อัปเดตข่าวสำเร็จ');
                            window.location.href = 'index.php';
                        } else {
                            alert('เกิดข้อผิดพลาด: ' + (data.message || 'ไม่ทราบสาเหตุ'));
                        }
                    },
                    error: function(xhr, status, err) {
                        console.error('AJAX Error:', {
                            status: xhr.status,
                            statusText: xhr.statusText,
                            responseText: xhr.responseText,
                            error: err
                        });

                        let errorMsg = 'เกิดข้อผิดพลาดในการเชื่อมต่อ';
                        if (xhr.responseText) {
                            try {
                                const errorData = JSON.parse(xhr.responseText);
                                errorMsg = errorData.message || errorMsg;
                            } catch (e) {
                                errorMsg = xhr.responseText;
                            }
                        }
                        alert(errorMsg);
                    },
                    complete: function() {
                        // ปิด loading และเปิดการใช้งานปุ่มอีกครั้ง
                        $submitBtn.prop('disabled', false).text('อัปเดตข่าว');
                        $('#editForm').data('submitting', false);
                    }
                });

                return false;
            });
        });
    </script>
</body>

</html>