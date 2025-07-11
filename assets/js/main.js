$(document).ready(function () {
    // โหลดข่าวจาก API
    function loadNews(category = "", status = "", keyword = "") {
        $.ajax({
            url: "api/fetch.php",
            method: "GET",
            data: {
                category: category,
                status: status,
                keyword: keyword,
            },
            dataType: "json",
            success: function (response) {
                const data = response.data || [];
                const tbody = $("#news-table tbody");
                tbody.empty();
                if (data.length === 0) {
                    tbody.append(`<tr><td colspan="7" style="text-align:center;">ไม่พบข่าวที่ค้นหา</td></tr>`);
                    return;
                }
                data.forEach(function (news) {
                    tbody.append(`
                    <tr>
                        <td>${news.image ? `<img src="${news.image}" width="120">` : 'ไม่มีภาพ'}</td>
                        <td class="content">
                            <div class="title">${news.title}</div><br>
                            <div class="des">${news.content}</div>
                        </td>
                        <td>${news.category}</td>
                        <td>
                            <label class="switch">
                                <input type="checkbox" class="toggle-status" data-id="${news.id}" ${news.status === 'active' ? 'checked' : ''}>
                                <span class="slider"></span>
                            </label>
                        </td>
                        <td>${news.created_at_th}</td>
                        <td>
                            <label class="switch">
                            <input type="checkbox" class="toggle-pin" data-id="${news.id}" ${news.pin == 1 ? 'checked' : ''}>
                            <span class="slider"></span>
                        </label>
                        </td>
                        <td>
                            <div class="action-icons">
                                <a href="edit.php?id=${news.id}" class="btn-edit" title="แก้ไข">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                <a href="#" class="btn-delete" data-id="${news.id}" title="ลบข่าว">
                                    <i class="fa-solid fa-trash-can"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                `);
                });
            },
            error: function (xhr, status, error) {
                console.error('โหลดข่าวล้มเหลว:', error);
            }
        });
    }

    $(document).ready(function () {
        loadNews(); // โหลดทั้งหมด

        // กรองหมวดหมู่ หรือสถานะ
        $("#filter-category, #filter-status").on("change", function () {
            const category = $("#filter-category").val();
            const status = $("#filter-status").val();
            const keyword = $("#search-input").val();
            loadNews(category, status, keyword);
        });

        // ค้นหาแบบ on input
        $('#search-button').on('click', function () {
            const keyword = $('#search-input').val();
            const category = $('#filter-category').val();
            const status = $('#filter-status').val();
            loadNews(category, status, keyword);
        });

        $('#clear-button').on('click', function () {
            $('#search-input').val('');
            $('#filter-category').val('');
            $('#filter-status').val('');
            loadNews(); // โหลดข่าวใหม่ทั้งหมด
        });
    });

    $("#news-table tbody").off("change", ".toggle-pin").on("change", ".toggle-pin", function () {
        const id = $(this).data("id");
        const pin = $(this).is(":checked") ? 1 : 0;
        $.post("api/update.php", { id, pin }, function (res) {
            if (res.success) {
                loadNews(category, status, keyword); // โหลดใหม่เรียงตาม pin ถูกต้อง
            } else {
                alert("อัปเดตปักหมุดล้มเหลว");
            }
        }, "json");
    });


    // ลบข่าว
    function deleteNews(id) {
        if (confirm("ยืนยันการลบข่าวนี้หรือไม่?")) {
            $.ajax({
                url: "api/delete.php",
                method: "POST",
                data: { id: id },
                dataType: "json",
                success: function (response) {
                    if (response.success) {
                        alert("ลบข่าวสำเร็จ");
                        loadNews(); // โหลดข่าวใหม่หลังลบ
                    } else {
                        alert("ลบข่าวล้มเหลว: " + (response.message || ''));
                    }
                },
                error: function (xhr, status, error) {
                    console.error('ลบข่าวล้มเหลว:', error);
                }
            });
        }
    }



    $(document).on('change', '#statusToggle', function () {
        const isChecked = $(this).is(':checked');
        $('#statusText').text(isChecked ? 'Active' : 'Inactive');
    });

    $(document).on('change', '.toggle-status', function () {
        const id = $(this).data('id');
        const newStatus = $(this).is(':checked') ? 'active' : 'inactive';
        const $label = $(this).closest('td').find('.status-label');

        $.ajax({
            url: 'api/toggle_status.php',
            method: 'POST',
            data: { id: id, status: newStatus },
            dataType: 'json',
            success: function (data) {
                if (data.success) {
                    $label.text(newStatus);
                } else {
                    alert('อัปเดตสถานะไม่สำเร็จ');
                }
            },
            error: function () {
                alert('เกิดข้อผิดพลาดขณะอัปเดตสถานะ');
            }
        });
    });

    // Event delegated สำหรับปุ่มลบ
    $("#news-table").on("click", ".btn-delete", function () {
        const id = $(this).data("id");
        deleteNews(id);
    });

    // Event delegated สำหรับปุ่มดูรายละเอียด (modal popup)
    $("#news-table").on("click", ".btn-view", function (e) {
        e.preventDefault();
        const id = $(this).data("id");
        $('#modal-body').html('กำลังโหลด...');
        $('#news-modal').fadeIn();
        $('#modal-body').load(`view.php?id=${id}`);
    });

    // เปิดแก้ไข popup
    $('#editForm').on('submit', function (e) {
        e.preventDefault();
        const form = new FormData(this);

        // ตรวจสอบขนาดไฟล์ (ถ้ามี)
        const file = this.image.files[0];
        if (file && file.size > 2 * 1024 * 1024) {
            alert("ไฟล์ภาพต้องไม่เกิน 2MB");
            return;
        }

        form.set('status', $('#statusToggle').is(':checked') ? 'active' : 'inactive');
        form.set('pin', $('#pinToggle').is(':checked') ? '1' : '0');

        $.ajax({
            url: 'api/update.php',
            type: 'POST',
            data: form,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (data) {
                if (data.success) {
                    alert('อัปเดตข่าวสำเร็จ');
                    window.location.href = 'index.php';
                } else {
                    alert('เกิดข้อผิดพลาด: ' + data.message);
                }
            },
            error: function () {
                alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
            }
        });
    });

    $(document).ready(function () {
        $('#image').on('change', function () {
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
                reader.onload = function (e) {
                    $('#preview').attr('src', e.target.result).show();
                };
                reader.readAsDataURL(file);
            }
        });
    });

    // ปิด modal เมื่อคลิกปุ่ม .close
    $(".close").on("click", function () {
        $('#news-modal').fadeOut();
    });

    // โหลดข่าวครั้งแรก
    loadNews();

});
